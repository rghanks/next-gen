'use strict';

const fs = require('fs');
const path = require('path');
const express = require('express');
const qrcode = require('qrcode');
const qrcodeTerminal = require('qrcode-terminal');
const { Client, LocalAuth, MessageMedia } = require('whatsapp-web.js');

const PORT = Number(process.env.WHATSAPP_BRIDGE_PORT || 3001);
const HOST = '127.0.0.1';
const SECRET = String(process.env.WHATSAPP_BRIDGE_SECRET || '').trim();
const ALLOWED_STORAGE_ROOT = path.resolve(__dirname, '..', 'storage', 'app');

const app = express();
app.use(express.json({ limit: '2mb' }));

let isReady = false;
let isAuthenticated = false;
let latestQrDataUrl = null;
let connectedPhone = null;
let lastError = null;

const client = new Client({
    authStrategy: new LocalAuth({
        dataPath: path.join(__dirname, '.wwebjs_auth'),
    }),
    puppeteer: {
        headless: true,
        args: [
            '--no-sandbox',
            '--disable-setuid-sandbox',
            '--disable-dev-shm-usage',
            '--disable-gpu',
        ],
    },
});

client.on('qr', async (qr) => {
    isReady = false;
    lastError = null;
    console.log('\n[WhatsApp Bridge] Scan this QR code with WhatsApp (Linked Devices):');
    qrcodeTerminal.generate(qr, { small: true });
    try {
        latestQrDataUrl = await qrcode.toDataURL(qr, { width: 280, margin: 1 });
    } catch (err) {
        console.error('[WhatsApp Bridge] QR image generation error:', err.message);
    }
});

client.on('authenticated', () => {
    isAuthenticated = true;
    latestQrDataUrl = null;
    lastError = null;
    console.log('[WhatsApp Bridge] Authenticated! Initializing chat client...');
});

client.on('ready', () => {
    isReady = true;
    isAuthenticated = true;
    latestQrDataUrl = null;
    lastError = null;
    connectedPhone = client.info && client.info.wid ? client.info.wid.user : null;
    console.log(`[WhatsApp Bridge] READY! Connected as +${connectedPhone || 'unknown'}`);
    console.log(`[WhatsApp Bridge] Listening on http://${HOST}:${PORT}`);
});

client.on('auth_failure', (msg) => {
    isReady = false;
    isAuthenticated = false;
    connectedPhone = null;
    latestQrDataUrl = null;
    lastError = 'Authentication failed: ' + msg + '. Click "Rescan QR" to reconnect.';
    console.error('[WhatsApp Bridge]', lastError);
});

client.on('disconnected', (reason) => {
    isReady = false;
    isAuthenticated = false;
    connectedPhone = null;
    latestQrDataUrl = null;
    lastError = 'Disconnected: ' + reason;
    console.warn('[WhatsApp Bridge]', lastError);
    setTimeout(() => {
        client.initialize().catch((err) => {
            console.error('[WhatsApp Bridge] Re-init error:', err.message);
        });
    }, 3000);
});

async function resetAndRescan() {
    isReady = false;
    isAuthenticated = false;
    connectedPhone = null;
    latestQrDataUrl = null;
    lastError = null;
    try {
        await client.destroy();
    } catch (_) {}
    const authDir = path.join(__dirname, '.wwebjs_auth');
    try {
        if (fs.existsSync(authDir)) {
            fs.rmSync(authDir, { recursive: true, force: true });
        }
    } catch (err) {
        console.warn('[WhatsApp Bridge] Could not clear auth dir:', err.message);
    }
    setTimeout(() => {
        client.initialize().catch((err) => {
            lastError = err.message;
            console.error('[WhatsApp Bridge] Re-init error:', err.message);
        });
    }, 1000);
}

function checkSecret(req, res, next) {
    if (!SECRET) return next();
    const provided = String(req.headers['x-bridge-secret'] || '');
    if (provided !== SECRET) {
        return res.status(401).json({ success: false, message: 'Unauthorized bridge request.' });
    }
    return next();
}

function normalizePhone(raw) {
    let digits = String(raw || '').replace(/\D+/g, '');
    if (digits.length === 11 && digits.startsWith('0')) {
        digits = '91' + digits.slice(1);
    } else if (digits.length === 10) {
        digits = '91' + digits;
    }
    return digits;
}

app.get('/', (req, res) => {
    const autoRefresh = !isReady ? '<meta http-equiv="refresh" content="3">' : '';
    const rescanBtn = `
        <form method="POST" action="/reconnect" style="margin-top:16px;" onsubmit="return confirm('Reset current WhatsApp session and generate a fresh QR code?');">
            <button type="submit" style="background:#0284c7;color:#fff;border:none;border-radius:6px;padding:8px 16px;font-size:13px;font-weight:600;cursor:pointer;">
                ${isReady ? 'Disconnect / Rescan QR' : 'Generate Fresh QR'}
            </button>
        </form>
    `;
    let body = '';
    if (isReady) {
        body = `
            <div style="color:#15803d;font-size:20px;font-weight:700;margin-bottom:8px;">Connected &amp; Ready</div>
            <p style="margin:0;color:#334155;">WhatsApp Number: <strong>+${connectedPhone || 'Connected'}</strong></p>
            <p style="margin:8px 0 0;color:#64748b;font-size:13px;">You can close this tab safely. Click <strong>WhatsApp</strong> in Lab Orders or Reports to send PDF reports automatically.</p>
            ${rescanBtn}
        `;
    } else if (latestQrDataUrl) {
        body = `
            <div style="color:#0369a1;font-size:18px;font-weight:700;margin-bottom:8px;">Scan QR Code to Connect WhatsApp</div>
            <p style="margin:0 0 12px;color:#475569;font-size:13px;">Open WhatsApp on phone &rarr; <strong>Linked Devices</strong> &rarr; <strong>Link a Device</strong></p>
            <img src="${latestQrDataUrl}" alt="WhatsApp QR Code" style="border:1px solid #cbd5e1;border-radius:8px;padding:8px;background:#fff;">
            ${rescanBtn}
        `;
    } else {
        body = `
            <div style="color:#b45309;font-size:18px;font-weight:700;margin-bottom:8px;">Starting WhatsApp Bridge...</div>
            <p style="margin:0;color:#475569;font-size:13px;">Please wait a few seconds. This page refreshes automatically.</p>
            ${lastError ? `<p style="color:#dc2626;font-size:12px;margin-top:8px;">${lastError}</p>` : ''}
            ${rescanBtn}
        `;
    }

    res.send(`<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>LMPath WhatsApp Bridge</title>
    ${autoRefresh}
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; background: #f1f5f9; display:flex; align-items:center; justify-content:center; min-height:100vh; margin:0; }
        .card { background:#fff; border:1px solid #cbd5e1; border-radius:10px; padding:28px 32px; max-width:420px; width:92%; text-align:center; box-shadow:0 4px 16px rgba(0,0,0,0.06); }
    </style>
</head>
<body><div class="card">${body}</div></body>
</html>`);
});

app.get('/status', (req, res) => {
    res.json({
        success: true,
        ready: isReady,
        authenticated: isAuthenticated,
        phone: connectedPhone,
        has_qr: Boolean(latestQrDataUrl),
        error: lastError,
    });
});

app.post('/send-pdf', checkSecret, async (req, res) => {
    if (!isReady) {
        return res.status(503).json({
            success: false,
            code: 'BRIDGE_NOT_READY',
            message: 'WhatsApp bridge is not connected yet. Open http://127.0.0.1:' + PORT + ' and scan the QR code.',
        });
    }

    try {
        const digits = normalizePhone(req.body.phone);
        const rawFilePath = String(req.body.file_path || '');
        const filename = String(req.body.filename || 'LabReport.pdf').replace(/[^a-zA-Z0-9._-]/g, '_');
        const caption = String(req.body.caption || '');

        if (digits.length < 10) {
            return res.status(422).json({ success: false, message: 'Invalid phone number.' });
        }

        if (!rawFilePath) {
            return res.status(422).json({ success: false, message: 'Missing PDF file_path.' });
        }

        const resolvedPath = path.resolve(rawFilePath);
        if (!resolvedPath.startsWith(ALLOWED_STORAGE_ROOT + path.sep) && resolvedPath !== ALLOWED_STORAGE_ROOT) {
            return res.status(403).json({ success: false, message: 'PDF path must be inside storage/app.' });
        }

        if (!fs.existsSync(resolvedPath)) {
            return res.status(404).json({ success: false, message: 'PDF file not found on disk.' });
        }

        const numberId = await client.getNumberId(digits);
        if (!numberId) {
            return res.status(422).json({
                success: false,
                message: `Number +${digits} is not registered on WhatsApp.`,
            });
        }

        const media = MessageMedia.fromFilePath(resolvedPath);
        media.filename = filename;

        const sent = await client.sendMessage(numberId._serialized, media, { caption });

        return res.json({
            success: true,
            phone: digits,
            message_id: sent && sent.id ? sent.id._serialized : null,
            message: `PDF report sent directly to +${digits} on WhatsApp.`,
        });
    } catch (err) {
        console.error('[WhatsApp Bridge] Send failed:', err);
        return res.status(500).json({
            success: false,
            message: 'Failed to send PDF via WhatsApp bridge: ' + (err.message || 'Unknown error'),
        });
    }
});

app.post('/reconnect', (req, res) => {
    resetAndRescan().catch((err) => {
        console.error('[WhatsApp Bridge] Reconnect error:', err.message);
    });
    if (req.headers.accept && req.headers.accept.includes('application/json')) {
        return res.json({ success: true, message: 'Resetting WhatsApp session. Fresh QR will appear shortly.' });
    }
    return res.redirect('/');
});

app.post('/logout', checkSecret, async (req, res) => {
    try {
        await client.logout();
        isReady = false;
        isAuthenticated = false;
        connectedPhone = null;
        res.json({ success: true, message: 'Logged out from WhatsApp.' });
    } catch (err) {
        res.status(500).json({ success: false, message: err.message });
    }
});

app.listen(PORT, HOST, () => {
    console.log(`[WhatsApp Bridge] Status & QR page: http://${HOST}:${PORT}`);
    client.initialize().catch((err) => {
        lastError = err.message;
        console.error('[WhatsApp Bridge] Init error:', err.message);
    });
});
