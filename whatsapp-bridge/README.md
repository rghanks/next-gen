# LMPath Local WhatsApp PDF Bridge

Sends the actual generated PDF report (with letterhead header & footer) directly into the patient's WhatsApp chat from your own WhatsApp number.

> **Note:** This uses an unofficial WhatsApp Web client (`whatsapp-web.js`). Use it responsibly for low-volume patient report notifications.

## Setup (one time)

```powershell
cd C:\xampp\htdocs\lmpath\whatsapp-bridge
npm install
```

## Run

```powershell
cd C:\xampp\htdocs\lmpath\whatsapp-bridge
npm start
```

1. Open **http://127.0.0.1:3001** in your browser (or look at the terminal).
2. Scan the QR code once with WhatsApp (**Linked Devices → Link a Device**).
3. Once it shows **Connected & Ready**, click **WhatsApp** in **Lab Orders** or **Reports** — the actual PDF report (with header) is sent directly inside the chat!

## Optional `.env` settings

```env
WHATSAPP_BRIDGE_ENABLED=true
WHATSAPP_BRIDGE_URL=http://127.0.0.1:3001
WHATSAPP_BRIDGE_SECRET=
```
