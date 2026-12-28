<#
  EduKSX-Planner lokal im Docker betreiben (Windows, PowerShell). Braucht nur Git und Docker Desktop.
  Das Skript holt den Stand von GitHub, führt ihn mit main zusammen, baut das Abbild und startet zwei Container:
  «eduksx-planner» (Anwendung) und «eduksx-planner-db» (PostgreSQL). Nochmals aufrufen = aktualisieren.

    .\docker-lokal.ps1                              Stand von main
    .\docker-lokal.ps1 -PullRequest 12              main und Pull Request 12, zusammengeführt nur auf diesem Rechner
    .\docker-lokal.ps1 -PullRequest 12 -AufGitHubMergen   dazu den Pull Request auf GitHub mergen, sobald die App läuft
    .\docker-lokal.ps1 -Branch mein-zweig           main und ein anderer Branch
    .\docker-lokal.ps1 -Demo                        leere Instanz mit erfundenen Terminen füllen
    .\docker-lokal.ps1 -Port 4201                   anderer Port, wenn 4200 belegt ist
    .\docker-lokal.ps1 -OhneBrowser

  Ohne -AufGitHubMergen ändert das Skript auf GitHub nichts. Der Checkout liegt in einer eigenen Kopie
  (%LOCALAPPDATA%\eduksx-planner-docker); der Arbeitsordner bleibt unberührt, nicht gepushte Änderungen sind darum nicht
  dabei. Termine und Konten bleiben in den Volumes «eduksx-planner-db» und «eduksx-planner-daten»; vor jedem Update
  entsteht eine Sicherung im Datenbank-Volume. Nur auf diesem Rechner erreichbar (127.0.0.1), nie für PROD oder TEST.
  Bauen, sichern und starten übernimmt docker/lokal.sh aus dem geholten Stand (#26), in der Git Bash (kommt mit Git für Windows).
#>
[CmdletBinding(DefaultParameterSetName = 'Main')]
param(
    [Parameter(ParameterSetName = 'PullRequest', Mandatory = $true)][ValidateRange(1, 999999)][int]$PullRequest,
    [Parameter(ParameterSetName = 'PullRequest')][switch]$AufGitHubMergen,
    [Parameter(ParameterSetName = 'Branch', Mandatory = $true)][ValidatePattern('^[A-Za-z0-9][A-Za-z0-9._/-]*$')][string]$Branch,
    [switch]$Demo,
    [ValidateRange(1024, 65535)][int]$Port = 4200,
    [string]$Konto = 'admin@schule.example',
    [switch]$OhneBrowser
)
$ErrorActionPreference = 'Stop'
$Name = 'eduksx-planner'
$NameDb = 'eduksx-planner-db'
$Repository = 'MarkusKeller8200/EduKSX-Planner'
$Quelle = "https://github.com/$Repository.git"
$DateiPasswort = Join-Path ([Environment]::GetFolderPath('LocalApplicationData')) 'EduKSX-Planner-Einmalpasswort.txt'
$Kopie = Join-Path ([Environment]::GetFolderPath('LocalApplicationData')) 'eduksx-planner-docker'

function Schritt($Text) { Write-Host "`n» $Text" -ForegroundColor Cyan }
function Ausfuehren([string]$Befehl, [string[]]$Argumente) {
    & $Befehl @Argumente
    if ($LASTEXITCODE -ne 0) { throw "Fehlgeschlagen: $Befehl $($Argumente -join ' ')" }
}

Schritt 'Git und Docker prüfen'
if (-not (Get-Command git -ErrorAction SilentlyContinue)) { throw 'Git fehlt. Bitte installieren: https://git-scm.com/download/win' }
if (-not (Get-Command docker -ErrorAction SilentlyContinue)) { throw 'Docker fehlt. Bitte Docker Desktop installieren: https://www.docker.com/products/docker-desktop/' }
$system = & docker version --format '{{.Server.Os}}'
if ($LASTEXITCODE -ne 0) { throw 'Docker läuft nicht. Bitte Docker Desktop starten und das Skript nochmals aufrufen.' }
if ("$system".Trim() -ne 'linux') { throw 'Docker Desktop steht auf Windows-Container. Bitte auf Linux-Container umstellen.' }
if ($AufGitHubMergen) {
    if (-not (Get-Command gh -ErrorAction SilentlyContinue)) { throw 'Für -AufGitHubMergen fehlt GitHub CLI: https://cli.github.com/ (danach «gh auth login»).' }
    & gh auth status --hostname github.com
    if ($LASTEXITCODE -ne 0) { throw 'GitHub CLI ist nicht angemeldet. Bitte «gh auth login» ausführen.' }
}

Schritt 'Stand von «main» aus GitHub holen'
if (-not (Test-Path (Join-Path $Kopie '.git'))) {
    Ausfuehren 'git' @('init', '--quiet', $Kopie)
}
# Zeilenenden wie im Repo (LF): im Container läuft Linux
Ausfuehren 'git' @('-C', $Kopie, 'config', 'core.autocrlf', 'false')
Ausfuehren 'git' @('-C', $Kopie, 'fetch', '--quiet', '--no-tags', $Quelle, '+refs/heads/main:refs/planner/main')
# --force verwirft auch einen abgebrochenen Merge des letzten Aufrufs
Ausfuehren 'git' @('-C', $Kopie, 'checkout', '--quiet', '--force', '--detach', 'refs/planner/main')
Ausfuehren 'git' @('-C', $Kopie, 'clean', '-fdxq')

$stand = 'main'
$kopf = ''
if ($PullRequest -or $Branch) {
    if ($PullRequest) { $stand = "Pull Request $PullRequest"; $ref = "refs/pull/$PullRequest/head" }
    else { $stand = "Branch $Branch"; $ref = "refs/heads/$Branch" }
    Schritt "$stand mit main zusammenführen (nur in der lokalen Kopie)"
    Ausfuehren 'git' @('-C', $Kopie, 'fetch', '--quiet', '--no-tags', $Quelle, "+${ref}:refs/planner/zweig")
    $kopf = "$(& git -C $Kopie rev-parse refs/planner/zweig)".Trim()
    & git -C $Kopie -c user.name=docker-lokal -c user.email=docker-lokal@localhost merge --quiet --no-edit -m "$stand (lokal)" refs/planner/zweig
    if ($LASTEXITCODE -ne 0) { throw "$stand lässt sich nicht ohne Konflikte mit main zusammenführen. Bitte zuerst dort main einarbeiten." }
}
if (-not (Test-Path (Join-Path $Kopie 'Dockerfile'))) {
    throw 'In diesem Stand fehlt das Dockerfile. Ist der Pull Request mit dem Modul noch offen? Dann mit -PullRequest <Nummer> aufrufen.'
}
if ($kopf) { $commit = $kopf } else { $commit = "$(& git -C $Kopie rev-parse HEAD)".Trim() }

if (-not (Test-Path (Join-Path $Kopie 'docker/lokal.sh'))) { throw 'In diesem Stand fehlt docker/lokal.sh. Bitte zuerst main in den Branch übernehmen.' }

# Git Bash über den Ordner von Git suchen: «bash» allein wäre unter Windows oft WSL
$bash = [IO.Path]::GetFullPath((Join-Path "$(& git --exec-path)".Trim() '../../../bin/bash.exe'))
if (-not (Test-Path $bash)) { throw 'Git Bash fehlt. Bitte Git für Windows installieren: https://git-scm.com/download/win' }

Schritt "Bauen, sichern und starten (Commit $($commit.Substring(0, 7)); beim ersten Mal einige Minuten)"
$werte = @{ PLANNER_PORT = "$Port"; LOKAL_BUILD = $commit }
try {
    foreach ($w in $werte.GetEnumerator()) { [Environment]::SetEnvironmentVariable($w.Key, $w.Value, 'Process') }
    Ausfuehren $bash @("$Kopie/docker/lokal.sh".Replace('\', '/'), '--ohne-pull')
}
finally {
    foreach ($w in $werte.Keys) { [Environment]::SetEnvironmentVariable($w, $null, 'Process') }
}

Schritt 'Erstes Konto'
$ausgabe = & docker exec --user www-data $Name php artisan planner:konto-anlegen $Konto Administration --falls-keines
if ($LASTEXITCODE -ne 0) { throw "Das erste Konto liess sich nicht anlegen: $ausgabe" }
$ausgabe | Write-Host
# Einmalpasswort als Datei im Benutzerprofil, bis es in der Anwendung ersetzt ist
$start = ($ausgabe | Select-String -Pattern '^Startpasswort: (\S+)').Matches
if ($start) {
    [IO.File]::WriteAllLines($DateiPasswort, [string[]]@("EduKSX-Planner auf diesem Rechner: http://localhost:$Port/", "E-Mail: $Konto", "Einmalpasswort: $($start[0].Groups[1].Value)", 'Gilt bis zur ersten Anmeldung. Danach diese Datei löschen (das macht auch der nächste Aufruf des Skripts).'), (New-Object Text.UTF8Encoding($true)))
}
elseif (Test-Path $DateiPasswort) {
    $offen = "$('select count(*) from planner.users where must_change_password' | & docker exec --interactive $NameDb psql --quiet --tuples-only --no-align --username planner --dbname planner)".Trim()
    if ($LASTEXITCODE -eq 0 -and $offen -eq '0') { Remove-Item $DateiPasswort }
}
if ($Demo) { Ausfuehren 'docker' @('exec', '--user', 'www-data', $Name, 'php', 'artisan', 'planner:demo') }

if ($AufGitHubMergen) {
    Schritt "Pull Request $PullRequest auf GitHub mergen"
    if ("$(& gh pr view $PullRequest --repo $Repository --json isDraft --jq .isDraft)".Trim() -eq 'true') {
        Ausfuehren 'gh' @('pr', 'ready', "$PullRequest", '--repo', $Repository)
    }
    # nur genau den Stand, der hier gebaut wurde und läuft
    & gh pr merge $PullRequest --repo $Repository --squash --match-head-commit $kopf
    if ($LASTEXITCODE -ne 0) { Write-Warning "Nicht gemergt (Prüfungen noch nicht grün oder neuer Stand). Die App läuft trotzdem. Später: https://github.com/$Repository/pull/$PullRequest" }
}

$adresse = "http://localhost:$Port/"
Write-Host ''
Write-Host "Läuft: EduKSX-Planner, $stand, Commit $($commit.Substring(0, 7))" -ForegroundColor Green
Write-Host "Adresse:       $adresse" -ForegroundColor Green
if (Test-Path $DateiPasswort) { Write-Host "Einmalpasswort: $DateiPasswort" -ForegroundColor Green }
Write-Host "Aktualisieren: Skript nochmals aufrufen.  Anhalten: docker stop $Name $NameDb  Starten: docker start $NameDb $Name"
if (-not $OhneBrowser) { Start-Process $adresse }
