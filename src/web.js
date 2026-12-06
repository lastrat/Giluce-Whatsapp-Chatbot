/**
 * Web server
 *  - /api/*   : REST API used by the Laravel dashboard (multi-session)
 *  - /        : legacy QR page for the admin session
 */

const express = require('express');
const path = require('path');
const crypto = require('crypto');
const sessionManager = require('./sessionManager');
const { isValidSessionId } = require('./sessionManager');

const app = express();
const PORT = process.env.PORT || process.env.WEB_PORT || 3000;
const HOST = process.env.HOST || '0.0.0.0';
const API_KEY = process.env.BOT_API_KEY || '';

app.use(express.json());
app.use(express.static(path.join(__dirname, '../public')));

// ==================== AUTH ====================

const isLocalRequest = (req) => {
    const ip = req.socket.remoteAddress || '';
    return ip === '127.0.0.1' || ip === '::1' || ip === '::ffff:127.0.0.1';
};

const safeEqual = (a, b) => {
    const ba = Buffer.from(String(a));
    const bb = Buffer.from(String(b));
    return ba.length === bb.length && crypto.timingSafeEqual(ba, bb);
};

/**
 * With BOT_API_KEY set: every request must send header X-Api-Key.
 * Without it: only requests from this machine are accepted.
 */
const requireApiKey = (req, res, next) => {
    if (API_KEY) {
        if (safeEqual(req.get('X-Api-Key') || '', API_KEY)) return next();
        return res.status(401).json({ ok: false, error: 'Invalid API key' });
    }
    if (isLocalRequest(req)) return next();
    return res.status(401).json({ ok: false, error: 'API key required for remote access' });
};

// ==================== API ====================

const api = express.Router();
api.use(requireApiKey);

const withSession = (req, res, next) => {
    const { id } = req.params;
    if (!isValidSessionId(id)) return res.status(400).json({ ok: false, error: 'Invalid session id' });
    const info = sessionManager.getSession(id);
    if (!info) return res.status(404).json({ ok: false, error: 'Session not found' });
    req.session = info;
    next();
};

api.get('/sessions', (req, res) => {
    res.json(sessionManager.getAllSessions());
});

api.post('/sessions', async (req, res) => {
    try {
        const deviceName = String(req.body?.device_name || 'WhatsApp').slice(0, 100);
        const info = await sessionManager.createSession({ deviceName });
        res.status(201).json({ ok: true, sessionId: info.id, session: sessionManager.toPublic(info) });
    } catch (err) {
        console.error('[API] create session failed:', err);
        res.status(500).json({ ok: false, error: err.message });
    }
});

api.get('/sessions/:id', withSession, (req, res) => {
    res.json({ ...sessionManager.toPublic(req.session), qr: req.session.qr });
});

api.get('/sessions/:id/qr', withSession, (req, res) => {
    res.json({ qr: req.session.qr, state: req.session.state, pairingCode: req.session.pairingCode });
});

api.post('/sessions/:id/reconnect', withSession, async (req, res) => {
    try {
        const info = await sessionManager.reconnectSession(req.params.id);
        res.json({ ok: true, session: sessionManager.toPublic(info) });
    } catch (err) {
        res.status(500).json({ ok: false, error: err.message });
    }
});

api.post('/sessions/:id/pairing-code', withSession, async (req, res) => {
    try {
        const code = await sessionManager.requestPairingCode(req.params.id, req.body?.phone);
        res.json({ ok: true, pairingCode: code });
    } catch (err) {
        res.status(400).json({ ok: false, error: err.message });
    }
});

api.delete('/sessions/:id', async (req, res) => {
    if (!isValidSessionId(req.params.id)) return res.status(400).json({ ok: false, error: 'Invalid session id' });
    try {
        await sessionManager.deleteSession(req.params.id);
        res.json({ ok: true });
    } catch (err) {
        res.status(500).json({ ok: false, error: err.message });
    }
});

api.post('/sessions/:id/send', withSession, async (req, res) => {
    const { phone, message } = req.body || {};
    if (!phone || !message) return res.status(400).json({ ok: false, error: 'phone and message are required' });
    if (req.session.state !== 'authenticated' || !req.session.socket) {
        return res.status(503).json({ ok: false, error: 'Session not connected' });
    }
    try {
        const jid = String(phone).replace(/\D/g, '') + '@s.whatsapp.net';
        await req.session.socket.sendMessage(jid, { text: String(message) });
        res.json({ ok: true });
    } catch (err) {
        res.status(500).json({ ok: false, error: err.message });
    }
});

app.use('/api', api);

// ==================== LEGACY ADMIN PAGE ====================

let qrData = null;
let connectionStatus = 'idle';
let statusMessage = 'En attente de connexion...';
let listeners = [];

const broadcast = () => {
    const payload = { qrData, connectionStatus, statusMessage };
    listeners.forEach(fn => { try { fn(payload); } catch {} });
};

app.get('/events', (req, res) => {
    res.setHeader('Content-Type', 'text/event-stream');
    res.setHeader('Cache-Control', 'no-cache');
    res.setHeader('Connection', 'keep-alive');
    res.write(`data: ${JSON.stringify({ qrData, connectionStatus, statusMessage })}\n\n`);
    const onStatus = (data) => res.write(`data: ${JSON.stringify(data)}\n\n`);
    listeners.push(onStatus);
    req.on('close', () => { listeners = listeners.filter(fn => fn !== onStatus); });
});

// "Connect" button of the legacy page: restart the admin session to get a new QR.
app.post('/qr', requireApiKey, async (req, res) => {
    const admin = [...sessionManager.sessions.values()].find(s => s.isAdmin);
    if (!admin) return res.status(404).json({ ok: false, error: 'No admin session' });
    try {
        await sessionManager.reconnectSession(admin.id);
        res.json({ ok: true });
    } catch (err) {
        res.status(500).json({ ok: false, error: err.message });
    }
});

// Kept for the legacy page; now protected like the API.
app.post('/send', requireApiKey, async (req, res) => {
    const { phone, message, sessionId } = req.body || {};
    if (!phone || !message) return res.status(400).json({ ok: false, error: 'Phone number and message are required' });
    const info = sessionId
        ? sessionManager.getSession(sessionId)
        : [...sessionManager.sessions.values()].find(s => s.isAdmin && s.state === 'authenticated');
    if (!info || !info.socket || info.state !== 'authenticated') {
        return res.status(503).json({ ok: false, error: 'WhatsApp not connected' });
    }
    try {
        await info.socket.sendMessage(String(phone).replace(/\D/g, '') + '@s.whatsapp.net', { text: String(message) });
        res.json({ ok: true, message: 'Message sent successfully' });
    } catch (error) {
        res.status(500).json({ ok: false, error: error.message || 'Failed to send message' });
    }
});

app.get('/', (req, res) => {
    res.sendFile(path.join(__dirname, '../public/index.html'));
});

const server = app.listen(PORT, HOST, () => {
    console.log(`Web interface: http://localhost:${PORT}  |  API: http://localhost:${PORT}/api`);
    if (!API_KEY) console.log('[API] BOT_API_KEY not set: API only accepts requests from localhost.');
});

module.exports = {
    updateQR: (qr) => {
        qrData = qr;
        if (qr) {
            connectionStatus = 'qr';
            statusMessage = 'Scannez le QR code avec WhatsApp';
        }
        broadcast();
    },
    setStatus: (status, message) => {
        connectionStatus = status;
        statusMessage = message || statusMessage;
        broadcast();
    },
    close: () => server.close()
};
