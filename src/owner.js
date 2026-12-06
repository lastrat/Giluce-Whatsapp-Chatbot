/**
 * Owner helpers for multi-session.
 *
 * - Admin session (the one started from the console): owners are config.ownerNumber,
 *   as before.
 * - User session (linked from the Laravel dashboard): the owner is the WhatsApp
 *   number linked to that session. config.ownerNumber has no rights there, and
 *   private content (view-once, deleted messages, statuses) is sent to the
 *   linked number, never to the admin.
 */

const config = require('../config');

const toNumber = (jid) => {
    if (!jid) return '';
    return String(jid).split('@')[0].split(':')[0];
};

const isAdminSession = (sock) => !sock?.giluceSession || !!sock.giluceSession.isAdmin;

const getBotNumber = (sock) => toNumber(sock?.user?.id);

const isOwner = (sender, sock) => {
    const senderNumber = toNumber(sender);
    if (!senderNumber) return false;

    // The linked account always owns its own bot
    const botNumber = getBotNumber(sock);
    if (botNumber && senderNumber === botNumber) return true;

    // Bot's own LID (messages from the linked account may come as @lid)
    const botLid = toNumber(sock?.user?.lid);
    if (botLid && senderNumber === botLid) return true;

    if (!isAdminSession(sock)) return false;
    return (config.ownerNumber || []).some(owner => toNumber(owner) === senderNumber);
};

/** Where private content (view-once, anti-delete, statuses) must be sent. */
const getOwnerJid = (sock, fallback = null) => {
    if (isAdminSession(sock) && config.ownerNumber?.[0]) {
        return `${toNumber(config.ownerNumber[0])}@s.whatsapp.net`;
    }
    const botNumber = getBotNumber(sock);
    if (botNumber) return `${botNumber}@s.whatsapp.net`;
    return fallback;
};

module.exports = { isOwner, getOwnerJid, isAdminSession, getBotNumber };
