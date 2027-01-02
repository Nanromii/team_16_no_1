# Disposable T5-A02 verification; never starts a scheduler or reuses a datadir.
[CmdletBinding()]
param(
    [Parameter(Mandatory)][string]$Php,
    [Parameter(Mandatory)][string]$MariaDbBin,
    [ValidateRange(1024,65535)][int]$DatabasePort = 43385,
    [string]$OutputRoot = (Join-Path $env:TEMP ('no1-a02-' + [guid]::NewGuid().ToString('N')))
)
$ErrorActionPreference = 'Stop'
$repo = Split-Path $PSScriptRoot -Parent
$Php = (Resolve-Path $Php).Path
$MariaDbBin = (Resolve-Path $MariaDbBin).Path
if ((& $Php -n -r 'echo PHP_VERSION;') -ne '8.6.0') { throw 'PHP 8.6.0 required.' }
if ($DatabasePort -eq 3306 -or (Get-NetTCPConnection -LocalPort $DatabasePort -State Listen -ErrorAction SilentlyContinue)) { throw 'Use a free, non-development port.' }
$OutputRoot = [IO.Path]::GetFullPath($OutputRoot)
if ($OutputRoot.StartsWith($repo, [StringComparison]::OrdinalIgnoreCase) -or (Test-Path -LiteralPath $OutputRoot)) { throw 'OutputRoot must be new and outside the repository.' }
function Write-Utf8($path, $text) { [IO.File]::WriteAllText($path, $text, [Text.UTF8Encoding]::new($false)) }
New-Item -ItemType Directory -Path "$OutputRoot/logs", "$OutputRoot/sessions" | Out-Null
$api = Join-Path $OutputRoot 'api'
foreach ($relative in @(git -C $repo ls-files final-api)) {
    $source = Join-Path $repo $relative
    if ((Get-Item -LiteralPath $source).Attributes -band [IO.FileAttributes]::ReparsePoint) { throw 'Source links are not permitted.' }
    $destination = Join-Path $OutputRoot ($relative -replace '^final-api/', 'api/')
    New-Item -ItemType Directory -Path (Split-Path $destination -Parent) -Force | Out-Null
    Copy-Item -LiteralPath $source -Destination $destination
}
foreach ($group in @('avatar','device','borrow')) {
    New-Item -ItemType Directory -Path "$api/web/$group" -Force | Out-Null
    Copy-Item -Path "$repo/database/fixtures/$group/seed-*.png" -Destination "$api/web/$group"
}
$ext = (Join-Path (Split-Path $Php) 'ext').Replace('\','/')
$private = $OutputRoot.Replace('\','/')
$ini = Join-Path $OutputRoot 'php.ini'
Write-Utf8 $ini @"
extension_dir="$ext"
extension=pdo_mysql
extension=mbstring
extension=fileinfo
extension=intl
extension=curl
date.timezone=Asia/Ho_Chi_Minh
session.save_path="$private/sessions"
display_errors=Off
log_errors=On
error_log="$private/logs/php.log"
"@
$env:NO1_TEST_DSN = "mysql:host=127.0.0.1;port=$DatabasePort;dbname=final_course_t5_a02_test;charset=utf8mb4"
$env:NO1_TEST_EXPECT_DATABASE = 'final_course_t5_a02_test'
$env:NO1_TEST_USER = 'root'; $env:NO1_TEST_PASS = ''; $env:NO1_TEST_API_ROOT = $api
Get-ChildItem Env: | Where-Object { $_.Name -like 'NO1_MAIL_*' -or $_.Name -like 'NO1_REMINDER_*' } | ForEach-Object { Remove-Item -LiteralPath ('Env:' + $_.Name) }
$config = @'
<?php
function db(): PDO {
    return new PDO('mysql:host=127.0.0.1;port=__PORT__;dbname=final_course_t5_a02_test;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
}
'@ -replace '__PORT__', $DatabasePort
Write-Utf8 "$api/app/common/db.php" $config
$setup = @'
<?php
$p = new PDO('mysql:host=127.0.0.1;port=' . $argv[1], 'root', '', [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
foreach (['final_course_t5_a02_test','final_course_t5_a02_wrong'] as $db) {
    $p->exec("CREATE DATABASE $db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $p->exec("USE $db");
    $p->exec(file_get_contents($argv[2] . '/database/schema.sql'));
    $p->exec(file_get_contents($argv[2] . '/database/seed.sql'));
}
'@
Write-Utf8 "$OutputRoot/setup.php" $setup
$dbProcess = $null
try {
    & "$MariaDbBin/mysql_install_db.exe" "--datadir=$OutputRoot/mysql" "--port=$DatabasePort" *> "$OutputRoot/logs/mysql-init.log"
    if ($LASTEXITCODE) { throw 'MariaDB initialization failed.' }
    $dbProcess = Start-Process "$MariaDbBin/mysqld.exe" @('--no-defaults',"--basedir=`"$(Split-Path $MariaDbBin)`"","--datadir=`"$OutputRoot/mysql`"","--port=$DatabasePort",'--bind-address=127.0.0.1','--console') -PassThru -WindowStyle Hidden -RedirectStandardOutput "$OutputRoot/logs/db.out.log" -RedirectStandardError "$OutputRoot/logs/db.err.log"
    $deadline = (Get-Date).AddSeconds(30)
    while (-not (Get-NetTCPConnection -LocalPort $DatabasePort -State Listen -ErrorAction SilentlyContinue)) {
        $dbProcess.Refresh()
        if ($dbProcess.HasExited -or (Get-Date) -gt $deadline) { throw 'Disposable database did not start.' }
        Start-Sleep -Milliseconds 200
    }
    & $Php -c $ini "$OutputRoot/setup.php" $DatabasePort $repo
    if ($LASTEXITCODE) { throw 'Fresh schema/seed creation failed.' }
    function Seed-Fingerprint {
        & "$MariaDbBin/mysql.exe" --no-defaults -h 127.0.0.1 -P $DatabasePort -u root --batch --skip-column-names -e 'CHECKSUM TABLE final_course_t5_a02_test.users, final_course_t5_a02_wrong.users;'
        if ($LASTEXITCODE) { throw 'Seed fingerprint failed.' }
    }
    $before = Seed-Fingerprint
    # Negative API-copy mismatch: guard must reject before parking any seed row or CLI deletion.
    Write-Utf8 "$api/app/common/db.php" ($config -replace 'final_course_t5_a02_test', 'final_course_t5_a02_wrong')
    & $Php -c $ini "$PSScriptRoot/inactive_user_cleanup_check.php" *> "$OutputRoot/logs/guard-mismatch.log"
    if ($LASTEXITCODE -eq 0) { throw 'Unsafe API/DSN mismatch was accepted.' }
    if (($before -join "`n") -ne ((Seed-Fingerprint) -join "`n") -or (Test-Path "$api/batch/log/delete_inactive_users.log")) { throw 'Negative guard test mutated data/log.' }
    Write-Utf8 "$api/app/common/db.php" $config
    $env:NO1_TEST_EXPECT_DATABASE = 'final_course'
    & $Php -c $ini "$PSScriptRoot/inactive_user_cleanup_check.php" *> "$OutputRoot/logs/guard-name.log"
    if ($LASTEXITCODE -eq 0 -or ($before -join "`n") -ne ((Seed-Fingerprint) -join "`n")) { throw 'Unsafe database-name guard failed.' }
    $env:NO1_TEST_EXPECT_DATABASE = 'final_course_t5_a02_test'
    Write-Output 'Negative guards: API/DSN mismatch and working DB name rejected; seed checksums unchanged.'
    foreach ($suite in @('inactive_user_cleanup_check','register_activate_check')) {
        & $Php -c $ini "$PSScriptRoot/$suite.php" 2>&1 | Out-File -LiteralPath "$OutputRoot/logs/$suite.log" -Encoding utf8
        if ($LASTEXITCODE) { throw "Suite $suite failed; inspect isolated logs." }
        Write-Output "$suite PASS"
        if (($before -join "`n") -ne ((Seed-Fingerprint) -join "`n")) { throw "Seed users changed after $suite." }
    }
    foreach ($group in @('avatar','device','borrow')) {
        $expected = @(Get-ChildItem -LiteralPath "$repo/database/fixtures/$group" -Filter 'seed-*.png' -File | ForEach-Object { $_.Name + ':' + (Get-FileHash $_.FullName).Hash } | Sort-Object)
        $actual = @(Get-ChildItem -LiteralPath "$api/web/$group" -File | Where-Object Name -ne '.gitkeep' | ForEach-Object { $_.Name + ':' + (Get-FileHash $_.FullName).Hash } | Sort-Object)
        if (($expected -join "`n") -ne ($actual -join "`n")) { throw "Fixture file/hash mismatch: $group" }
    }
    $hashes = foreach ($file in @(git -C $repo ls-files final-api)) {
        if ($file -eq 'final-api/app/common/db.php') { continue }
        $copy = Join-Path $api ($file -replace '^final-api/','')
        if ((Get-FileHash (Join-Path $repo $file)).Hash -ne (Get-FileHash $copy).Hash) { throw "Copy identity mismatch: $file" }
        (Get-FileHash $copy -Algorithm SHA256).Hash + '  ' + $file
    }
    Write-Utf8 "$OutputRoot/source-sha256.txt" ($hashes -join "`n")
    Write-Utf8 "$OutputRoot/result.json" (@{source=(git -C $repo rev-parse HEAD);port=$DatabasePort;completed=(Get-Date -Format o);negativeGuards=2;status='PASS'} | ConvertTo-Json)
    Write-Output "Verified source hashes; private evidence: $OutputRoot"
} finally {
    if ($dbProcess -and -not $dbProcess.HasExited) {
        & "$MariaDbBin/mysqladmin.exe" --no-defaults -h 127.0.0.1 -P $DatabasePort -u root shutdown 2>$null
        if (-not $dbProcess.WaitForExit(10000)) { Stop-Process -Id $dbProcess.Id }
    }
}
