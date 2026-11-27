param([Parameter(Mandatory=$true)][string]$BackupFile)
$ErrorActionPreference='Stop'
$resolvedBackup=(Resolve-Path -LiteralPath $BackupFile).Path
Set-Location -LiteralPath (Split-Path -Parent $PSScriptRoot)
docker compose cp "$resolvedBackup" db:/tmp/booknest-restore-check.sql
if ($LASTEXITCODE -ne 0) { throw 'Copy backup gagal.' }
# Restore only to a dedicated scratch schema; application data is never overwritten.
docker compose cp scripts/verify-backup.sh db:/tmp/booknest-verify-backup.sh
if ($LASTEXITCODE -ne 0) { throw 'Copy script verifikasi gagal.' }
docker compose exec -T db sh /tmp/booknest-verify-backup.sh
if ($LASTEXITCODE -ne 0) { throw 'Validasi pemulihan gagal.' }
docker compose exec -T db rm /tmp/booknest-restore-check.sql
docker compose exec -T db rm /tmp/booknest-verify-backup.sh
Write-Host 'Pemulihan pada database booknest_restore_check berhasil. Database aplikasi tidak diubah.'
