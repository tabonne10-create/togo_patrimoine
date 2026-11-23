#Requires -Version 5.1
<#
.SYNOPSIS
  Relance locale TogoPatrim (dev) — lecture seule sur les données.
.DESCRIPTION
  - Vérifie Docker Desktop et les conteneurs PostgreSQL (démarrage si arrêtés).
  - Vérifie les ports applicatifs et relance UNIQUEMENT les services Laravel manquants.
  - Vérifie les URL et les connexions bases en lecture seule.
  - Ne lance aucune migration, ne modifie aucun .env, ne supprime aucun volume,
    ne tue aucun processus inconnu, n'affiche aucun secret.
.NOTES
  Usage : powershell -ExecutionPolicy Bypass -File scripts\restart-local.ps1

  Interface auth : http://127.0.0.1:8001 de préférence. Si le port 8001 est
  occupé par un processus qui n'a pas pu être arrêté proprement, l'interface
  bascule sur http://127.0.0.1:8011 et l'URL active est affichée à la fin.

  Arrêt propre d'un ancien processus bloquant le port 8001 (à exécuter
  SOI-MÊME dans un PowerShell administrateur, jamais par ce script) :
    $pid8001 = (Get-NetTCPConnection -LocalPort 8001 -State Listen |
        Select-Object -First 1 -ExpandProperty OwningProcess)
    Stop-Process -Id $pid8001   # ou : taskkill /PID $pid8001 /F
#>

$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
Set-Location $root

$containers = @(
    @{ Name = 'togopatrim-db-auth';       Port = 15433 },
    @{ Name = 'togopatrim-db-patrimoine'; Port = 15434 },
    @{ Name = 'togopatrim-db-inventaire'; Port = 15435 },
    @{ Name = 'togopatrim-db-mouvements'; Port = 15436 },
    @{ Name = 'togopatrim-db-documents';  Port = 15437 }
)

function Write-Step($msg) { Write-Host "`n== $msg ==" -ForegroundColor Cyan }
function Write-Ok($msg)   { Write-Host "  OK  $msg" -ForegroundColor Green }
function Write-Warn2($msg){ Write-Host "  !   $msg" -ForegroundColor Yellow }
function Write-Bad($msg)  { Write-Host "  ERR $msg" -ForegroundColor Red }

# Teste si une URL repond (2xx/3xx ou erreur HTTP < 500 = service vivant).
function Test-ServiceUrl([string]$url) {
    try {
        $ProgressPreference = 'SilentlyContinue'
        Invoke-WebRequest $url -UseBasicParsing -TimeoutSec 6 | Out-Null
        return $true
    } catch {
        $resp = $_.Exception.Response
        if ($resp -and [int]$resp.StatusCode -lt 500) { return $true }
        return $false
    }
}

# ---------- 0b. Port de l'interface auth ----------
# 8001 si libre ou déjà fonctionnel ; 8011 si 8001 est squatté par un
# processus figé (écoute sans répondre). Ce script ne tue rien :
# le processus squatteur doit être arrêté manuellement (voir en-tête).
$authWebPort = 8001
$authWebUrl  = 'http://127.0.0.1:8001/login'
$authFallback = $false
if (-not (Test-ServiceUrl $authWebUrl)) {
    $squatter = Get-NetTCPConnection -LocalPort 8001 -State Listen -ErrorAction SilentlyContinue
    if ($squatter) {
        $authWebPort = 8011
        $authWebUrl  = 'http://127.0.0.1:8011/login'
        $authFallback = $true
        Write-Warn2 "Port 8001 occupe par un processus qui ne repond pas (PID $($squatter[0].OwningProcess)) — interface basculee sur 8011"
        Write-Warn2 "Pour liberer 8001 : Stop-Process -Id $($squatter[0].OwningProcess) dans un PowerShell administrateur"
    }
}

$services = @(
    @{ Name = 'auth-web';       Dir = 'services\auth-service';      Port = $authWebPort; Url = $authWebUrl },
    @{ Name = 'auth-api';       Dir = 'services\auth-service';      Port = 8010; Url = 'http://127.0.0.1:8010/api/auth/me' },
    @{ Name = 'patrimoine';     Dir = 'services\patrimoine-service'; Port = 8002; Url = 'http://127.0.0.1:8002/api/assets' },
    @{ Name = 'inventaire';     Dir = 'services\inventaire-service'; Port = 8003; Url = 'http://127.0.0.1:8003/api/campaigns' },
    @{ Name = 'mouvements';     Dir = 'services\mouvements-service'; Port = 8004; Url = 'http://127.0.0.1:8004/api/movements' },
    @{ Name = 'documents';      Dir = 'services\documents-service';  Port = 8005; Url = 'http://127.0.0.1:8005/api/documents' }
)

# ---------- 1. Docker ----------
Write-Step 'Docker'
try {
    $dockerVersion = docker info --format '{{.ServerVersion}}'
    Write-Ok "Docker actif ($dockerVersion)"
} catch {
    Write-Bad 'Docker Desktop ne repond pas. Demarrez Docker Desktop puis relancez ce script.'
    exit 1
}

# ---------- 2. Conteneurs bases ----------
Write-Step 'Conteneurs bases de donnees'
foreach ($c in $containers) {
    $state = docker inspect -f '{{.State.Status}}' $c.Name 2>$null
    if ($state -eq 'running') {
        Write-Ok "$($c.Name) deja actif (port $($c.Port))"
    } elseif ($state) {
        docker start $c.Name | Out-Null
        Write-Ok "$($c.Name) demarre"
    } else {
        Write-Bad "$($c.Name) introuvable — lancez 'docker compose up -d db-*' une premiere fois"
        exit 1
    }
}

# ---------- 2b. Mailpit (capture SMTP dev, UI :8025) ----------
Write-Step 'Mailpit (emails de test)'
$mpState = docker inspect -f '{{.State.Status}}' togopatrim-mailpit 2>$null
if ($mpState -eq 'running') {
    Write-Ok 'togopatrim-mailpit deja actif (UI http://127.0.0.1:8025)'
} elseif ($mpState) {
    docker start togopatrim-mailpit | Out-Null
    Write-Ok 'togopatrim-mailpit demarre'
} else {
    docker compose --profile dev up -d mailpit | Out-Null
    Write-Ok 'togopatrim-mailpit cree et demarre (UI http://127.0.0.1:8025)'
}

# ---------- 3. Ports applicatifs ----------
Write-Step 'Ports applicatifs'
$toStart = @()
foreach ($s in $services) {
    $listening = Get-NetTCPConnection -LocalPort $s.Port -State Listen -ErrorAction SilentlyContinue
    $urlOk = $false
    try {
        $ProgressPreference = 'SilentlyContinue'
        $r = Invoke-WebRequest $s.Url -UseBasicParsing -TimeoutSec 6
        $urlOk = $true
    } catch {
        $resp = $_.Exception.Response
        if ($resp -and [int]$resp.StatusCode -lt 500) { $urlOk = $true } # 401/404 = service vivant
    }
    if ($urlOk) {
        Write-Ok "$($s.Name) repond sur $($s.Port)"
    } elseif ($listening) {
        Write-Warn2 "$($s.Name) ecoute sur $($s.Port) mais ne repond pas — processus fige, intervention manuelle requise"
    } else {
        Write-Warn2 "$($s.Name) absent — demarrage"
        $toStart += $s
    }
}

# ---------- 4. Lancement des services manquants ----------
foreach ($s in $toStart) {
    $dir = Join-Path $root $s.Dir
    $log = Join-Path $env:TEMP "togopatrim-$($s.Name).log"
    $envVars = 'DB_CONNECTION','DB_DATABASE','DB_HOST','DB_PORT','DB_USERNAME','DB_PASSWORD'
    foreach ($v in $envVars) { Remove-Item "env:$v" -ErrorAction SilentlyContinue }
    $argList = @('-NoProfile','-Command',"Set-Location '$dir'; php artisan serve --host=127.0.0.1 --port=$($s.Port) --no-reload *> '$log'")
    Start-Process powershell -ArgumentList $argList -WindowStyle Hidden
    Write-Ok "$($s.Name) lance (journal: $log)"
}

if ($toStart.Count -gt 0) { Start-Sleep 5 }

# ---------- 4b. Worker de file d'attente (emails) ----------
# QUEUE_CONNECTION=database : les NotificationMail sont traités par
# `php artisan queue:work`. On ne lance qu'une instance et on ne tue
# jamais un worker existant (détection par ligne de commande).
$workerRunning = Get-CimInstance Win32_Process -Filter "Name like 'php%'" -ErrorAction SilentlyContinue |
    Where-Object { $_.CommandLine -match 'queue:work' }
if ($workerRunning) {
    Write-Ok "Worker queue:work deja actif (PID $($workerRunning[0].ProcessId))"
} else {
    $dir = Join-Path $root 'services\auth-service'
    $log = Join-Path $env:TEMP 'togopatrim-queue-worker.log'
    $argList = @('-NoProfile','-Command',"Set-Location '$dir'; php artisan queue:work database --sleep=3 --tries=2 --timeout=60 *> '$log'")
    Start-Process powershell -ArgumentList $argList -WindowStyle Hidden
    Write-Ok "Worker queue:work lance (journal: $log)"
}

# ---------- 5. Verification finale ----------
Write-Step 'Verification des URL'
$fail = 0
foreach ($s in $services) {
    try {
        $ProgressPreference = 'SilentlyContinue'
        $r = Invoke-WebRequest $s.Url -UseBasicParsing -TimeoutSec 10
        Write-Ok "$($s.Name) -> HTTP $($r.StatusCode)"
    } catch {
        $resp = $_.Exception.Response
        if ($resp -and [int]$resp.StatusCode -lt 500) {
            Write-Ok "$($s.Name) -> HTTP $([int]$resp.StatusCode) (auth requise = normal)"
        } else {
            Write-Bad "$($s.Name) ne repond pas"
            $fail++
        }
    }
}

Write-Step 'Verification des bases (lecture seule)'
foreach ($c in $containers) {
    $db  = ($c.Name -replace 'togopatrim-db-','') + '_db'
    $usr = ($c.Name -replace 'togopatrim-db-','') + '_user'
    $out = docker exec $c.Name psql -U $usr -d $db -t -A -c "select count(*) from information_schema.tables where table_schema='public'" 2>$null
    if ($LASTEXITCODE -eq 0) { Write-Ok "$db : $($out.Trim()) tables" }
    else { Write-Bad "$db injoignable"; $fail++ }
}

Write-Step 'Resultat'
$interfaceUrl = ($services | Where-Object { $_.Name -eq 'auth-web' }).Url -replace '/login$', ''
if ($fail -eq 0) { Write-Ok "Tous les services repondent. Interface : $interfaceUrl" }
else { Write-Warn2 "$fail verification(s) en echec — voir messages ci-dessus" }
if ($authFallback) {
    Write-Warn2 "URL active de l'interface : $interfaceUrl (port 8001 occupe — voir en-tete du script pour la commande d'arret)"
}
exit $fail
