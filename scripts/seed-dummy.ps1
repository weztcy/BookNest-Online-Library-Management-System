$ErrorActionPreference = 'Stop'
Set-Location -LiteralPath (Split-Path -Parent $PSScriptRoot)

function Invoke-DummyDocker {
    & docker @args
    if ($LASTEXITCODE -ne 0) { throw "Docker gagal: $($args -join ' ')" }
}

# Start only the services needed for stored data and HTTP checks.
Invoke-DummyDocker compose up -d db backend frontend
$dummySchedulerWasRunning = @(docker compose ps --status running --services) -contains 'scheduler'
if ($dummySchedulerWasRunning) { Invoke-DummyDocker compose stop scheduler }
try {
    & "$PSScriptRoot/backup.ps1"
    foreach ($item in @(
        @('backend/database/seeders/MassiveDummySeeder.php', '/app/database/seeders/MassiveDummySeeder.php'),
        @('scripts/dummy-state.php', '/tmp/dummy-state.php'),
        @('scripts/verify-dummy.php', '/tmp/verify-dummy.php')
    )) {
        Invoke-DummyDocker compose cp $item[0] "backend:$($item[1])"
    }
    Invoke-DummyDocker compose exec -T backend php /tmp/dummy-state.php capture
    Invoke-DummyDocker compose exec -T backend php artisan db:seed --class=MassiveDummySeeder --force
    Invoke-DummyDocker compose exec -T backend php /tmp/dummy-state.php verify
    Invoke-DummyDocker compose exec -T backend php /tmp/verify-dummy.php
    node scripts/dummy-http-check.mjs
    if ($LASTEXITCODE -ne 0) { throw 'Pemeriksaan HTTP dataset gagal.' }
} finally {
    if ($dummySchedulerWasRunning) { Invoke-DummyDocker compose start scheduler }
}
Write-Host 'Dataset dummy tersimpan dan lolos verifikasi database/API.'
