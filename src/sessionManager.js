/**
 * Session Manager - Multi-session mode
 *
 * Each WhatsApp account linked through the Laravel dashboard gets its own
 * session (folder in /sessions/<id>) and its own Baileys socket. All sessions
 * share the same command handler.
 *
 * sessions/<id>/meta.json stores { deviceName, createdAt, isAdmin }.
 * A session folder without meta.json (created by the old single-session mode)
 * is treated as the admin session.
 */

const {
    default: makeWASocket,
    useMultiFileAuthState,
    fetchLatestBaileysVersion,
    DisconnectReason
} = require('@whiskeysockets/baileys');
const EventEmitter = require('events');
const pino = require('pino');
const path = require('path');
const fs = require('fs');
const https = require('https');
const crypto = require('crypto');
const qrcode = require('qrcode');

const SESSIONS_DIR = path.join(__dirname, '../sessions');
const MAX_RECONNECT_ATTEMPTS = 10;
const WA_VERSION_FILE = path.join(SESSIONS_DIR, '.wa-version.json');

if (!fs.existsSync(SESSIONS_DIR)) {
    fs.mkdirSync(SESSIONS_DIR, { recursive: true });
}

const DEFAULT_AGENT = process.env.NODE_TLS_REJECT_UNAUTHORIZED === '0'
    ? new https.Agent({ rejectUnauthorized: false })
    : undefined;

const isValidSessionId = (id) => typeof id === 'string' && /^[A-Za-z0-9_-]{1,64}$/.test(id);

class SessionManager extends EventEmitter {
    constructor() {
        super();
        this.sessions = new Map();
        this.logger = pino({ level: process.env.BAILEYS_LOG_LEVEL || 'warn' });
        this.baileysVersion = null;
        this.baileysVersionAt = 0;
        this.messageHandler = null;   // (sock, msg) => Promise
        this.socketSetup = null;      // (sock, info) => void, called for every new socket
    }

    // ==================== FILES ====================

    getSessionDir(sessionId) {
        if (!isValidSessionId(sessionId)) throw new Error('Invalid session id');
        return path.join(SESSIONS_DIR, sessionId);
    }

    readMeta(sessionId) {
        const metaPath = path.join(this.getSessionDir(sessionId), 'meta.json');
        try {
            return JSON.parse(fs.readFileSync(metaPath, 'utf-8'));
        } catch {
            return { deviceName: 'Admin', isAdmin: true, createdAt: new Date().toISOString() };
        }
    }

    writeMeta(sessionId, meta) {
        const dir = this.getSessionDir(sessionId);
        if (!fs.existsSync(dir)) fs.mkdirSync(dir, { recursive: true });
        fs.writeFileSync(path.join(dir, 'meta.json'), JSON.stringify(meta, null, 2));
    }

    /** Delete WhatsApp credentials but keep meta.json, so a new QR can be generated. */
    clearAuth(sessionId) {
        const dir = this.getSessionDir(sessionId);
        if (!fs.existsSync(dir)) return;
        for (const file of fs.readdirSync(dir)) {
            if (file === 'meta.json') continue;
            fs.rmSync(path.join(dir, file), { recursive: true, force: true });
        }
    }

    // ==================== WHATSAPP WEB VERSION ====================

    /**
     * WhatsApp rejects outdated client versions with "Connection Failure (405)".
     * fetchLatestBaileysVersion() does NOT throw when offline: it silently returns
     * the (old) version bundled with Baileys. So we only trust a fetched version
     * (isLatest), keep the last good one on disk, and retry the fetch later.
     */
    async getWaVersion(forceRefresh = false) {
        const fresh = this.baileysVersion && Date.now() - this.baileysVersionAt < 6 * 3600_000;
        if (fresh && !forceRefresh) return this.baileysVersion;

        try {
            const result = await fetchLatestBaileysVersion();
            if (result?.isLatest && Array.isArray(result.version)) {
                this.baileysVersion = result.version;
                this.baileysVersionAt = Date.now();
                try { fs.writeFileSync(WA_VERSION_FILE, JSON.stringify(result.version)); } catch {}
                return this.baileysVersion;
            }
            console.warn('[Sessions] Could not fetch the latest WhatsApp Web version:', result?.error?.message || 'unknown');
        } catch (err) {
            console.warn('[Sessions] Could not fetch the latest WhatsApp Web version:', err.message);
        }

        // Fallback: last version that worked (in memory, then on disk)
        if (this.baileysVersion) return this.baileysVersion;
        try {
            const saved = JSON.parse(fs.readFileSync(WA_VERSION_FILE, 'utf-8'));
            if (Array.isArray(saved)) {
                this.baileysVersion = saved;
                this.baileysVersionAt = 0; // stale: retry the fetch next time
                return saved;
            }
        } catch {}
        return undefined; // Baileys bundled version (may be rejected with 405)
    }

    // ==================== LIFECYCLE ====================

    /** Start every session found on disk (called once at boot). */
    async restoreAll() {
        const dirs = fs.readdirSync(SESSIONS_DIR, { withFileTypes: true })
            .filter(d => d.isDirectory() && isValidSessionId(d.name));
        for (const dir of dirs) {
            try {
                await this.startSession(dir.name);
            } catch (err) {
                console.error(`[Sessions] Failed to restore ${dir.name}:`, err.message);
            }
        }
        return dirs.length;
    }

    /** Create a brand new session (new QR code). */
    async createSession({ deviceName = 'WhatsApp', isAdmin = false } = {}) {
        const sessionId = crypto.randomUUID();
        this.writeMeta(sessionId, { deviceName, isAdmin, createdAt: new Date().toISOString() });
        await this.startSession(sessionId);
        return this.sessions.get(sessionId);
    }

    async startSession(sessionId) {
        const sessionDir = this.getSessionDir(sessionId);
        if (!fs.existsSync(sessionDir)) fs.mkdirSync(sessionDir, { recursive: true });

        const meta = this.readMeta(sessionId);
        let info = this.sessions.get(sessionId);
        if (!info) {
            info = {
                id: sessionId,
                deviceName: meta.deviceName,
                isAdmin: !!meta.isAdmin,
                createdAt: meta.createdAt ? new Date(meta.createdAt) : new Date(),
                socket: null,
                state: 'connecting',
                qr: null,
                qrRaw: null,
                pairingCode: null,
                phoneNumber: null,
                name: null,
                lastSeen: null,
                lastError: null,
                reconnectAttempts: 0,
                reconnectTimer: null,
                generation: 0,
                stopped: false
            };
            this.sessions.set(sessionId, info);
        }
        info.stopped = false;
        await this._openSocket(info);
        return info;
    }

    async _openSocket(info) {
        // Close any previous socket of this session without triggering reconnection
        const generation = ++info.generation;
        this._closeSocket(info);

        const sessionDir = this.getSessionDir(info.id);
        const { state, saveCreds } = await useMultiFileAuthState(sessionDir);
        const version = await this.getWaVersion();

        const sock = makeWASocket({
            auth: state,
            version,
            browser: ['Chrome', 'Windows', '10.0'],
            logger: this.logger,
            printQRInTerminal: false,
            connectTimeoutMs: 60_000,
            keepAliveIntervalMs: 20_000,
            syncFullHistory: false,
            markOnlineOnConnect: false,
            getMessage: async () => undefined,
            agent: DEFAULT_AGENT,
            fetchAgent: DEFAULT_AGENT
        });

        // Lets handler/commands know which session a socket belongs to
        sock.giluceSession = { id: info.id, isAdmin: info.isAdmin };
        info.socket = sock;
        info.state = state.creds?.registered ? 'connecting' : 'waiting_qr';

        const isCurrent = () => info.generation === generation && !info.stopped;

        sock.ev.on('creds.update', saveCreds);

        sock.ev.on('connection.update', async (update) => {
            if (!isCurrent()) return;
            const { connection, lastDisconnect, qr } = update;

            if (qr) {
                info.qrRaw = qr;
                info.state = 'waiting_qr';
                try {
                    info.qr = await qrcode.toDataURL(qr);
                } catch (err) {
                    console.error(`[Sessions] ${info.id}: QR render failed`, err.message);
                }
                this.emit('qr', info, qr);
                this.emit('update', info);
            }

            if (connection === 'open') {
                info.state = 'authenticated';
                info.qr = null;
                info.qrRaw = null;
                info.pairingCode = null;
                info.lastError = null;
                info.reconnectAttempts = 0;
                info.phoneNumber = sock.user?.id?.split(':')[0]?.split('@')[0] || null;
                info.name = sock.user?.name || sock.user?.verifiedName || null;
                info.lastSeen = new Date();
                console.log(`[Sessions] ${info.id}: connected as ${info.phoneNumber}`);
                this.emit('update', info);
            }

            if (connection === 'close') {
                const statusCode = lastDisconnect?.error?.output?.statusCode;
                const message = lastDisconnect?.error?.message || 'unknown';
                info.lastError = `${message} (${statusCode ?? 'n/a'})`;
                console.log(`[Sessions] ${info.id}: connection closed - ${info.lastError}`);
                this._handleClose(info, statusCode);
                this.emit('update', info);
            }
        });

        sock.ev.on('messages.upsert', async ({ messages }) => {
            if (!isCurrent() || !this.messageHandler) return;
            info.lastSeen = new Date();
            for (const msg of messages) {
                try {
                    await this.messageHandler(sock, msg);
                } catch (err) {
                    console.error(`[Sessions] ${info.id}: message handler error`, err);
                }
            }
        });

        if (this.socketSetup) {
            try { this.socketSetup(sock, info); } catch (err) {
                console.error(`[Sessions] ${info.id}: socket setup error`, err);
            }
        }
    }

    _handleClose(info, statusCode) {
        if (info.stopped) return;

        // Logged out from the phone: credentials are dead, user must scan again
        if (statusCode === DisconnectReason.loggedOut) {
            info.state = 'logged_out';
            info.phoneNumber = null;
            info.socket = null;
            this.clearAuth(info.id);
            return;
        }

        // Another instance opened the same session: don't fight it
        if (statusCode === DisconnectReason.connectionReplaced) {
            info.state = 'error';
            info.socket = null;
            return;
        }

        // QR never scanned: stop until the user asks for a new one
        const registered = info.socket?.authState?.creds?.registered;
        if (statusCode === DisconnectReason.timedOut && !registered && info.state === 'waiting_qr') {
            info.state = 'qr_expired';
            info.qr = null;
            info.socket = null;
            return;
        }

        if (info.reconnectAttempts >= MAX_RECONNECT_ATTEMPTS) {
            info.state = 'error';
            info.socket = null;
            return;
        }

        // 405 = WhatsApp refused our client version: refresh it before retrying
        if (statusCode === 405) this.baileysVersionAt = 0;

        info.reconnectAttempts++;
        info.state = 'connecting';
        // Restart required (right after pairing) -> reconnect immediately
        const delay = statusCode === DisconnectReason.restartRequired
            ? 0
            : Math.min(3000 * info.reconnectAttempts, 30000);
        clearTimeout(info.reconnectTimer);
        info.reconnectTimer = setTimeout(() => {
            if (info.stopped) return;
            this._openSocket(info).catch(err => {
                console.error(`[Sessions] ${info.id}: reconnect failed`, err.message);
                this._handleClose(info, undefined);
            });
        }, delay);
    }

    _closeSocket(info) {
        clearTimeout(info.reconnectTimer);
        const old = info.socket;
        info.socket = null;
        if (old) {
            try { old.ev.removeAllListeners(); } catch {}
            try { old.end(undefined); } catch {}
        }
    }

    /**
     * Restart a session. If it is not logged in, the old credentials are
     * wiped so a fresh QR code is generated.
     */
    async reconnectSession(sessionId) {
        const info = this.sessions.get(sessionId);
        if (!info) return null;
        if (info.state !== 'authenticated') {
            this._closeSocket(info);
            this.clearAuth(sessionId);
            info.qr = null;
            info.pairingCode = null;
        }
        info.reconnectAttempts = 0;
        info.stopped = false;
        await this._openSocket(info);
        return info;
    }

    /** Link with an 8-character code instead of a QR. phone: digits with country code. */
    async requestPairingCode(sessionId, phone) {
        const info = this.sessions.get(sessionId);
        if (!info) throw new Error('Session not found');
        if (info.state === 'authenticated') throw new Error('Session already connected');

        const number = String(phone || '').replace(/\D/g, '');
        if (number.length < 8 || number.length > 15) throw new Error('Invalid phone number');

        // The socket must be fresh and waiting for login
        if (!info.socket || info.state !== 'waiting_qr') {
            await this.reconnectSession(sessionId);
        }
        await this._waitFor(info, i => i.state === 'waiting_qr' && i.socket, 20000);

        const code = await info.socket.requestPairingCode(number);
        info.pairingCode = code;
        this.emit('update', info);
        return code;
    }

    _waitFor(info, predicate, timeoutMs) {
        return new Promise((resolve, reject) => {
            if (predicate(info)) return resolve();
            const timer = setTimeout(() => {
                this.off('update', check);
                reject(new Error('Timeout waiting for session'));
            }, timeoutMs);
            const check = (updated) => {
                if (updated.id === info.id && predicate(info)) {
                    clearTimeout(timer);
                    this.off('update', check);
                    resolve();
                }
            };
            this.on('update', check);
        });
    }

    /** Log out from WhatsApp and remove the session completely. */
    async deleteSession(sessionId) {
        const info = this.sessions.get(sessionId);
        if (info) {
            info.stopped = true;
            const sock = info.socket;
            if (sock && info.state === 'authenticated') {
                try { await sock.logout(); } catch {}
            }
            this._closeSocket(info);
            this.sessions.delete(sessionId);
        }
        const dir = this.getSessionDir(sessionId);
        if (fs.existsSync(dir)) fs.rmSync(dir, { recursive: true, force: true });
        return !!info;
    }

    // ==================== QUERIES ====================

    getSession(sessionId) {
        return this.sessions.get(sessionId);
    }

    toPublic(info) {
        return {
            id: info.id,
            deviceName: info.deviceName,
            name: info.name || info.deviceName,
            phoneNumber: info.phoneNumber,
            state: info.state,
            isAdmin: info.isAdmin,
            pairingCode: info.pairingCode,
            lastError: info.lastError,
            createdAt: info.createdAt,
            lastSeen: info.lastSeen
        };
    }

    getAllSessions() {
        return [...this.sessions.values()].map(info => this.toPublic(info));
    }

    async shutdown() {
        for (const info of this.sessions.values()) {
            info.stopped = true;
            this._closeSocket(info);
        }
    }
}

module.exports = new SessionManager();
module.exports.isValidSessionId = isValidSessionId;
