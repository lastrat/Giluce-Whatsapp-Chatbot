/**
 * Giluce WhatsApp Bot - Multi-session mode
 *
 * Every session in /sessions is started at boot. New sessions are created
 * from the Laravel dashboard through the API (src/web.js).
 */

process.env.PUPPETEER_SKIP_DOWNLOAD = 'true';
process.env.PUPPETEER_SKIP_CHROMIUM_DOWNLOAD = 'true';

const path = require('path');

// Load .env (BOT_API_KEY, PORT...) if present - Node >= 20.12
try { process.loadEnvFile(path.join(__dirname, '.env')); } catch {}

const config = require('./config');
const sessionManager = require('./src/sessionManager');
const handler = require('./src/handler');
const groupJoins = require('./src/utils/groupjoins');
const QRCode = require('qrcode-terminal');
const webInterface = require('./src/web');

const STATE_LABELS = {
    waiting_qr: 'Scannez le QR code avec WhatsApp',
    connecting: 'Connexion...',
    authenticated: 'Connecté',
    logged_out: 'Déconnecté depuis le téléphone. Cliquez sur Connecter.',
    qr_expired: 'QR code expiré. Cliquez sur Connecter.',
    error: 'Erreur de connexion. Cliquez sur Connecter.'
};

const startBot = async () => {
    console.log('Starting Giluce WhatsApp Bot (multi-session)...');

    // Every session (admin or user) goes through the same handler
    sessionManager.messageHandler = (sock, msg) => handler.handleMessage(sock, msg);
    sessionManager.socketSetup = (sock) => {
        sock.ev.on('group-participants.update', (update) => {
            handler.handleGroupUpdate(sock, update).catch(err =>
                console.error('[GroupUpdate] error:', err.message));
        });
        handler.initializeAntiCall(sock);
        groupJoins.attach(sock); // join log used by .nouveaux
    };

    // Admin session: QR in the terminal + legacy page on http://localhost:3000
    sessionManager.on('qr', (info, qr) => {
        if (!info.isAdmin) return;
        console.log('\n========== QR code (session admin) ==========');
        QRCode.generate(qr, { small: true });
        webInterface.updateQR(info.qr);
    });
    sessionManager.on('update', (info) => {
        if (!info.isAdmin) return;
        const label = info.state === 'authenticated'
            ? `Connecté en tant que ${info.phoneNumber}`
            : (STATE_LABELS[info.state] || info.state);
        webInterface.setStatus(info.state === 'authenticated' ? 'connected' : info.state, label);
    });

    const restored = await sessionManager.restoreAll();
    console.log(`[Sessions] ${restored} session(s) restored`);

    // First launch: create the admin session so the owner can scan in the terminal
    if (restored === 0) {
        await sessionManager.createSession({ deviceName: 'Admin', isAdmin: true });
    }

    handler.initializeAutomation();

    console.log(`
╔═══════════════════════════════════════════════════╗
║   Giluce WhatsApp Bot - Multi-session             ║
║   ⚡ Prefix: ${config.prefix}                                    ║
║   👑 Owner: ${config.ownerName[0]}                            ║
║   🌐 Admin QR: http://localhost:${process.env.PORT || 3000}              ║
╚═══════════════════════════════════════════════════╝
    `);
};

startBot().catch((err) => {
    console.error('Failed to start bot:', err);
    process.exit(1);
});

const shutdown = async () => {
    console.log('\nShutting down...');
    await sessionManager.shutdown();
    webInterface.close();
    process.exit(0);
};
process.on('SIGINT', shutdown);
process.on('SIGTERM', shutdown);
