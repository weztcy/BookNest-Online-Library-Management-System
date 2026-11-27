$ErrorActionPreference = 'Stop'
$projectRoot = Split-Path -Parent $PSScriptRoot
Set-Location -LiteralPath $projectRoot
if (!(Test-Path -LiteralPath '.env')) {
    function New-Secret { return [Convert]::ToBase64String([System.Security.Cryptography.RandomNumberGenerator]::GetBytes(32)) }
    @("APP_KEY=base64:$(New-Secret)","DB_PASSWORD=$(New-Secret)","DB_ROOT_PASSWORD=$(New-Secret)","DEMO_PASSWORD=$(New-Secret)") | Set-Content -LiteralPath '.env' -Encoding utf8
}
docker compose up -d --build db backend mailpit
if ($LASTEXITCODE -ne 0) { throw 'Docker build/start gagal.' }
docker compose exec -T backend php artisan migrate --force
if ($LASTEXITCODE -ne 0) { throw 'Migrasi gagal.' }
docker compose exec -T backend php artisan db:seed --force
if ($LASTEXITCODE -ne 0) { throw 'Seeding gagal.' }
docker compose up -d --build frontend scheduler backup
if ($LASTEXITCODE -ne 0) { throw 'Frontend/start scheduler gagal.' }
Write-Host 'BookNest: http://localhost:8088 | Kotak email lokal: http://localhost:8028'
Write-Host 'Akun demo: admin@booknest.local, petugas@booknest.local, anggota@booknest.local. Kata sandi ada pada DEMO_PASSWORD di .env.'
