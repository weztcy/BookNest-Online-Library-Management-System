$ErrorActionPreference='Stop'
Set-Location -LiteralPath (Split-Path -Parent $PSScriptRoot)
New-Item -ItemType Directory -Force -Path 'backups' | Out-Null
$backupName = 'booknest-' + (Get-Date -Format 'yyyyMMdd-HHmmss') + '.sql'
# Redirection stays inside the container to preserve exact bytes in Windows PowerShell.
docker compose exec -T db sh -c 'mariadb-dump --single-transaction --routines --events -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE" > /tmp/booknest-backup.sql'
if ($LASTEXITCODE -ne 0) { throw 'Backup database gagal.' }
docker compose cp db:/tmp/booknest-backup.sql "backups/$backupName"
if ($LASTEXITCODE -ne 0) { throw 'Penyalinan backup gagal.' }
docker compose exec -T db rm /tmp/booknest-backup.sql
Write-Host "Backup tersimpan: backups/$backupName"
