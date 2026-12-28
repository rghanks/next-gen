$ErrorActionPreference = "Stop"

$BridgeDir = Split-Path -Parent $MyInvocation.MyCommand.Path
Set-Location $BridgeDir

Write-Host "=== LMPath WhatsApp Bridge - Single Command Setup ===" -ForegroundColor Cyan

# 1. Check Node.js
if (-not (Get-Command node -ErrorAction SilentlyContinue)) {
    Write-Host "ERROR: Node.js is not installed. Please install Node.js LTS from https://nodejs.org and re-run setup." -ForegroundColor Red
    exit 1
}
Write-Host "[1/4] Node.js found: $(node -v)" -ForegroundColor Green

# 2. Install dependencies
Write-Host "[2/4] Installing npm packages (this may take 1-2 minutes on first run)..." -ForegroundColor Yellow
npm install --no-audit --no-fund
if ($LASTEXITCODE -ne 0) {
    Write-Host "ERROR: npm install failed." -ForegroundColor Red
    exit 1
}

# 3. Create hidden launcher + Windows Startup shortcut
Write-Host "[3/4] Configuring always-on auto-start on Windows boot..." -ForegroundColor Yellow
$VbsPath = Join-Path $BridgeDir "start-bridge-hidden.vbs"
$WatchdogPath = Join-Path $BridgeDir "watchdog.bat"
$VbsContent = @"
Set WshShell = CreateObject("WScript.Shell")
WshShell.CurrentDirectory = "$BridgeDir"
WshShell.Run """$WatchdogPath""", 0, False
"@
Set-Content -Path $VbsPath -Value $VbsContent -Encoding ASCII

$StartupDir = [Environment]::GetFolderPath("Startup")
$ShortcutPath = Join-Path $StartupDir "LMPath WhatsApp Bridge.lnk"
$WshShell = New-Object -ComObject WScript.Shell
$Shortcut = $WshShell.CreateShortcut($ShortcutPath)
$Shortcut.TargetPath = "wscript.exe"
$Shortcut.Arguments = """$VbsPath"""
$Shortcut.WorkingDirectory = $BridgeDir
$Shortcut.Description = "LMPath Local WhatsApp PDF Bridge (Auto-start)"
$Shortcut.Save()

# 4. Start bridge now if not already running on port 3001
Write-Host "[4/4] Starting WhatsApp Bridge in background..." -ForegroundColor Yellow
$AlreadyRunning = $false
try {
    $null = Invoke-WebRequest -Uri "http://127.0.0.1:3001/status" -TimeoutSec 2 -UseBasicParsing
    $AlreadyRunning = $true
} catch {
    $AlreadyRunning = $false
}

if (-not $AlreadyRunning) {
    Start-Process -FilePath "wscript.exe" -ArgumentList "`"$VbsPath`""
    Start-Sleep -Seconds 3
}

Write-Host ""
Write-Host "SETUP COMPLETE!" -ForegroundColor Green
Write-Host "  - Bridge URL (QR / Status / Rescan): http://127.0.0.1:3001" -ForegroundColor Cyan
Write-Host "  - Auto-start shortcut added to: $ShortcutPath" -ForegroundColor Gray
Write-Host "  - Auto-restarts automatically on crash or PC restart." -ForegroundColor Gray
Write-Host "  - Logs saved to: $(Join-Path $BridgeDir 'bridge.log')" -ForegroundColor Gray

# Open QR/status page in default browser
Start-Process "http://127.0.0.1:3001"
