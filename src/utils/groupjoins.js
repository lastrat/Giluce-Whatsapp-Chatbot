/**
 * Group joins - Records who joined which group, and when.
 *
 * WhatsApp does not expose the join date of existing members, so we keep our
 * own log. Each join arrives as a system ("stub") message carrying the server
 * timestamp, including joins that happened while the bot was offline.
 *
 * database/groupjoins.json:
 *   { since: { <sessionId>: ms }, groups: { <groupId>: [{ lid, pn, name, at }] } }
 */

const fs = require('fs');
const path = require('path');
const { WAMessageStubType } = require('@whiskeysockets/baileys');

const DEFAULT_FILE = path.join(__dirname, '../../database/groupjoins.json');
const DAY = 24 * 3600 * 1000;

const JOIN_STUBS = new Set([
    WAMessageStubType.GROUP_PARTICIPANT_ADD,
    WAMessageStubType.GROUP_PARTICIPANT_INVITE,
    WAMessageStubType.GROUP_PARTICIPANT_ADD_REQUEST_JOIN,
    WAMessageStubType.GROUP_PARTICIPANT_ACCEPT,
    WAMessageStubType.GROUP_PARTICIPANT_LINKED_GROUP_JOIN
]);

// ==================== STORAGE ====================

let file = DEFAULT_FILE;
let cache = null;

const load = () => {
    if (cache) return cache;
    if (!fs.existsSync(file)) {
        cache = { since: {}, groups: {} };
        return cache;
    }
    // A corrupted file must throw here: starting empty would overwrite the log
    const data = JSON.parse(fs.readFileSync(file, 'utf-8'));
    cache = { since: data.since || {}, groups: data.groups || {} };
    return cache;
};

const save = () => {
    const tmp = `${file}.tmp`;
    fs.writeFileSync(tmp, JSON.stringify(cache, null, 2));
    fs.renameSync(tmp, file);
};

/** Use another file (tests). */
const useFile = (newFile) => { file = newFile; cache = null; };

// ==================== RECORDING ====================

/** "123:4@s.whatsapp.net" -> "123@s.whatsapp.net" */
const normalize = (jid) => (typeof jid === 'string' && jid.includes('@'))
    ? jid.replace(/:\d+@/, '@')
    : null;

/** Live events carry JSON participants, history sync may carry plain JIDs. */
const parseParticipant = (param) => {
    let p = param;
    if (typeof param === 'string') {
        try { p = JSON.parse(param); } catch { p = { id: param }; }
    }
    if (!p || typeof p !== 'object') return null;
    const jids = [p.id, p.phoneNumber, p.lid].map(normalize).filter(Boolean);
    const lid = jids.find(j => j.endsWith('@lid')) || null;
    const pn = jids.find(j => j.endsWith('@s.whatsapp.net')) || null;
    return lid || pn ? { lid, pn } : null;
};

const samePerson = (a, b) => !!((a.lid && a.lid === b.lid) || (a.pn && a.pn === b.pn));

/** Records the joins found in a list of messages. Returns how many were added. */
const recordMessages = (messages) => {
    const data = load();
    let added = 0;
    let changed = false;

    for (const msg of messages || []) {
        const groupId = msg?.key?.remoteJid;
        if (!groupId?.endsWith('@g.us')) continue;

        if (JOIN_STUBS.has(msg.messageStubType)) {
            const at = Number(msg.messageTimestamp) * 1000;
            if (!at) continue;
            const joins = data.groups[groupId] || (data.groups[groupId] = []);
            for (const param of msg.messageStubParameters || []) {
                const person = parseParticipant(param);
                // Two bots in the same group receive the same event
                if (!person || joins.some(j => j.at === at && samePerson(j, person))) continue;
                joins.push({ ...person, name: null, at });
                added++;
                changed = true;
            }
        } else if (msg.pushName && !msg.key.fromMe && data.groups[groupId]) {
            // The join event has no name: learn it when the person writes
            const sender = parseParticipant({ id: msg.key.participant, phoneNumber: msg.key.participantAlt });
            if (!sender) continue;
            for (const join of data.groups[groupId]) {
                if (join.name !== msg.pushName && samePerson(join, sender)) {
                    join.name = msg.pushName;
                    changed = true;
                }
            }
        }
    }

    if (changed) save();
    return added;
};

/** Start recording on a session's socket. */
const attach = (sock) => {
    const safely = (fn) => {
        try { fn(); } catch (err) { console.error('[GroupJoins] error:', err.message); }
    };

    safely(() => {
        const id = sock.giluceSession?.id || 'default';
        const data = load();
        if (!data.since[id]) {
            data.since[id] = Date.now();
            save();
        }
    });
    sock.ev.on('messages.upsert', ({ messages }) => safely(() => recordMessages(messages)));
    // Sent by WhatsApp right after linking: may contain a few older joins
    sock.ev.on('messaging-history.set', ({ messages }) => safely(() => recordMessages(messages)));
};

/** When this session started recording joins (ms), or null. */
const getTrackingStart = (sock) => load().since[sock?.giluceSession?.id || 'default'] || null;

/** People who joined in [start, end[, oldest first, one entry per person (latest join). */
const getJoins = (groupId, start, end) => {
    const result = [];
    const joins = (load().groups[groupId] || [])
        .filter(j => j.at >= start && j.at < end)
        .sort((a, b) => b.at - a.at);
    for (const join of joins) {
        if (!result.some(r => samePerson(r, join))) result.push({ ...join });
    }
    return result.reverse();
};

// ==================== PERIODS ====================

/** Calendar date of a timestamp in a timezone. weekday: 0 = Monday */
const localDate = (ms, timeZone) => {
    const parts = Object.fromEntries(new Intl.DateTimeFormat('en-US', {
        timeZone, year: 'numeric', month: 'numeric', day: 'numeric'
    }).formatToParts(ms).map(p => [p.type, Number(p.value)]));
    const { year, month, day } = parts;
    return { year, month, day, weekday: (new Date(Date.UTC(year, month - 1, day)).getUTCDay() + 6) % 7 };
};

/** Timestamp of midnight in a timezone. Out-of-range days roll over, like Date. */
const midnight = (year, month, day, timeZone) => {
    const wanted = Date.UTC(year, month - 1, day);
    const offsetAt = (ms) => {
        const p = Object.fromEntries(new Intl.DateTimeFormat('en-US', {
            timeZone, hourCycle: 'h23', year: 'numeric', month: 'numeric', day: 'numeric',
            hour: 'numeric', minute: 'numeric', second: 'numeric'
        }).formatToParts(ms).map(x => [x.type, Number(x.value)]));
        return Date.UTC(p.year, p.month - 1, p.day, p.hour, p.minute, p.second) - ms;
    };
    const guess = wanted - offsetAt(wanted);
    return wanted - offsetAt(guess);
};

const parseDate = (text) => {
    const m = /^(\d{1,2})[/.-](\d{1,2})[/.-](\d{4})$/.exec(text);
    if (!m) return null;
    const [day, month, year] = m.slice(1).map(Number);
    const d = new Date(Date.UTC(year, month - 1, day));
    return d.getUTCMonth() === month - 1 && d.getUTCDate() === day ? { year, month, day } : null;
};

/**
 * "semaine derniere", "7j", "01/12/2026 10/12/2026"... -> { start, end, label }
 * end is exclusive. Returns null when the text is not understood.
 */
const parsePeriod = (text, timeZone, now = Date.now()) => {
    const input = String(text || '').toLowerCase()
        .normalize('NFD').replace(/[̀-ͯ]/g, '')
        .replace(/['’]/g, ' ').replace(/\s+/g, ' ').trim();
    const { year, month, day, weekday } = localDate(now, timeZone);
    const at = (y, m, d) => midnight(y, m, d, timeZone);
    const until = now + 1;

    switch (input) {
        case 'aujourd hui':
        case 'jour':
            return { start: at(year, month, day), end: until, label: "aujourd'hui" };
        case 'hier':
            return { start: at(year, month, day - 1), end: at(year, month, day), label: 'hier' };
        case '':
        case 'semaine':
        case 'cette semaine':
            return { start: at(year, month, day - weekday), end: until, label: 'cette semaine' };
        case 'semaine derniere':
        case 'la semaine derniere':
            return { start: at(year, month, day - weekday - 7), end: at(year, month, day - weekday), label: 'la semaine dernière' };
        case 'mois':
        case 'ce mois':
            return { start: at(year, month, 1), end: until, label: 'ce mois-ci' };
        case 'mois dernier':
        case 'le mois dernier':
            return { start: at(year, month - 1, 1), end: at(year, month, 1), label: 'le mois dernier' };
    }

    const days = /^(\d{1,3}) ?(?:j|jours?)$/.exec(input);
    if (days && Number(days[1]) > 0) {
        const n = Number(days[1]);
        return { start: now - n * DAY, end: until, label: n === 1 ? 'les dernières 24 h' : `les ${n} derniers jours` };
    }

    const words = input.replace(/^du /, '').replace(/ au /, ' ').split(' ');
    const dates = words.map(parseDate);
    if (words.length > 2 || dates.some(d => !d)) return null;
    const [from, to = from] = dates;
    const start = at(from.year, from.month, from.day);
    const end = at(to.year, to.month, to.day + 1);
    if (end <= start) return null;
    return { start, end, label: words.length === 2 ? `du ${words[0]} au ${words[1]}` : `le ${words[0]}` };
};

module.exports = {
    attach,
    recordMessages,
    getJoins,
    getTrackingStart,
    parsePeriod,
    samePerson,
    parseParticipant,
    useFile
};
