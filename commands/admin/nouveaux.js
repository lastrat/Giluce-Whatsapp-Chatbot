/**
 * Nouveaux Command - List the people who joined the group during a period
 */

const config = require('../../config');
const { getJoins, getCoverageStart, loadHistory, parsePeriod, parseParticipant, samePerson } = require('../../src/utils/groupjoins');

const MAX_LINES = 200;

const USAGE = [
    '📋 *Utilisation de .nouveaux*',
    '',
    '.nouveaux → cette semaine',
    ".nouveaux aujourd'hui",
    '.nouveaux hier',
    '.nouveaux semaine derniere',
    '.nouveaux mois',
    '.nouveaux mois dernier',
    '.nouveaux 7j → les 7 derniers jours',
    '.nouveaux 01/12/2026 → un jour précis',
    '.nouveaux 01/12/2026 10/12/2026 → entre deux dates',
    '',
    'Ajoutez *vcf* à la fin pour recevoir un fichier de contacts à importer dans le téléphone.',
    'Exemple : .nouveaux semaine derniere vcf'
].join('\n');

const formatDate = (ms) => new Date(ms).toLocaleString('fr-FR', {
    timeZone: config.timezone, day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit'
});

/** Why the list may be incomplete, by loadHistory() status. */
const HISTORY_ISSUES = {
    end: "Le téléphone lié au bot n'a pas d'historique plus ancien pour ce groupe.",
    timeout: "Le téléphone lié au bot n'a pas renvoyé la suite de l'historique. Vérifiez qu'il est allumé et connecté à Internet, puis relancez la commande.",
    limit: "L'historique est long : relancez la commande pour continuer la recherche.",
    busy: "Une recherche est déjà en cours : réessayez dans quelques minutes.",
    error: "La lecture de l'historique a échoué : réessayez plus tard."
};

/** Find the phone number behind a LID when the join event did not include it. */
const resolvePhone = async (sock, join, members) => {
    if (join.pn) return join.pn;
    const member = members.find(m => samePerson(m, join));
    if (member?.pn) return member.pn;
    try {
        const pn = await sock.signalRepository?.lidMapping?.getPNForLID(join.lid);
        return pn ? pn.replace(/:\d+@/, '@') : null;
    } catch {
        return null;
    }
};

const escapeVcf = (text) => text.replace(/[\r\n]+/g, ' ').replace(/([\\,;])/g, '\\$1');

const buildVcf = (contacts, groupName) => contacts.map(c => [
    'BEGIN:VCARD',
    'VERSION:3.0',
    `FN:${escapeVcf(c.name || `${groupName} ${c.number}`)}`,
    `TEL;TYPE=CELL;waid=${c.number}:+${c.number}`,
    'END:VCARD'
].join('\r\n')).join('\r\n') + '\r\n';

module.exports = {
    name: 'nouveaux',
    category: 'admin',
    description: 'List people who joined the group during a period',
    usage: '.nouveaux [semaine | semaine derniere | mois | 7j | JJ/MM/AAAA JJ/MM/AAAA] [vcf]',
    groupOnly: true,
    adminOnly: true,

    async execute(sock, msg, args, context) {
        const { from, groupMetadata } = context;
        const reply = (text) => sock.sendMessage(from, { text }, { quoted: msg });

        try {
            const words = args.filter(Boolean);
            const wantsVcf = words.at(-1)?.toLowerCase() === 'vcf';
            if (wantsVcf) words.pop();

            const period = parsePeriod(words.join(' '), config.timezone);
            if (!period) return await reply(USAGE);

            // Joins older than the bot's own log are read from the phone's history
            let warning = '';
            const known = getCoverageStart(sock, from);
            if (!known || period.start < known) {
                await reply("⏳ Je remonte l'historique du groupe, cela peut prendre quelques minutes…");
                const status = await loadHistory(sock, from, period.start, msg).catch(err => {
                    console.error('[nouveaux cmd] history error:', err);
                    return 'error';
                });
                if (status !== 'done') {
                    const start = getCoverageStart(sock, from) || Date.now();
                    warning = `\n\n⚠️ Liste complète seulement depuis le ${formatDate(start)}. ${HISTORY_ISSUES[status]}`;
                }
            }

            const joins = getJoins(from, period.start, period.end);
            if (!joins.length) {
                return await reply(`📭 Aucune arrivée enregistrée : ${period.label}.${warning}`);
            }

            const members = (groupMetadata?.participants || []).map(parseParticipant).filter(Boolean);
            const people = [];
            for (const join of joins) {
                const pn = await resolvePhone(sock, join, members);
                const person = { ...join, pn };
                people.push({
                    name: join.name,
                    number: pn ? pn.split('@')[0] : null,
                    at: join.at,
                    left: members.length > 0 && !members.some(m => samePerson(m, person))
                });
            }

            const groupName = groupMetadata?.subject || 'Groupe';

            if (wantsVcf) {
                const contacts = people.filter(p => p.number);
                if (!contacts.length) return await reply('❌ WhatsApp masque le numéro de toutes ces personnes : impossible de créer le fichier.');
                const hidden = people.length - contacts.length;
                return await sock.sendMessage(from, {
                    document: Buffer.from(buildVcf(contacts, groupName), 'utf-8'),
                    mimetype: 'text/vcard',
                    fileName: 'nouveaux-membres.vcf',
                    caption: `📇 ${contacts.length} contact(s) : ${period.label}` +
                        (hidden ? `\n🔒 ${hidden} numéro(s) masqué(s) par WhatsApp, non inclus.` : '') + warning
                }, { quoted: msg });
            }

            // Plain numbers, no mentions: listing people must not notify them all
            const lines = people.slice(0, MAX_LINES).map((p, i) =>
                `${i + 1}. ${p.number ? `+${p.number}` : '🔒 numéro masqué'}${p.name ? ` (${p.name})` : ''}` +
                `\n    ${formatDate(p.at)}${p.left ? ' · a quitté le groupe' : ''}`);
            if (people.length > MAX_LINES) {
                lines.push(`… et ${people.length - MAX_LINES} autre(s). Ajoutez *vcf* à la commande pour tout recevoir.`);
            }

            await reply(`👥 *${groupName}*\n${people.length} arrivée(s) : ${period.label}\n\n${lines.join('\n')}${warning}`);
        } catch (err) {
            console.error('[nouveaux cmd] error:', err);
            await reply('❌ Impossible de récupérer la liste des arrivées.');
        }
    }
};
