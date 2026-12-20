# Updates only the explicit fixture filenames; never arbitrary uploaded files or DB rows.
$ErrorActionPreference = 'Stop'
foreach ($group in @('avatar', 'device', 'borrow')) {
    $destination = Join-Path (Split-Path (Split-Path $PSScriptRoot -Parent) -Parent) "final-api/web/$group"
    New-Item -ItemType Directory -Path $destination -Force | Out-Null
    foreach ($file in Get-ChildItem -LiteralPath (Join-Path $PSScriptRoot $group) -Filter 'seed-*.png' -File) {
        Copy-Item -LiteralPath $file.FullName -Destination (Join-Path $destination $file.Name) -Force
    }
}
Write-Output 'Installed labeled seed fixtures only. Database and non-seed uploads are unchanged.'
