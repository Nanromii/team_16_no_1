# Reproducible local T5 regression. Runtime/tooling stays outside the repository.
[CmdletBinding()]
param(
    [Parameter(Mandatory)][string]$Php,
    [Parameter(Mandatory)][string]$NodeDirectory,
    [Parameter(Mandatory)][string]$MariaDbBin,
    [Parameter(Mandatory)][string]$ApacheRoot,
    [Parameter(Mandatory)][string]$PlaywrightModule,
    [Parameter(Mandatory)][string]$Chrome,
    [ValidateRange(1024,65535)][int]$DatabasePort = 43382,
    [ValidateSet('all','accounts','catalog','devices','device-search','loans','overview','reminder','viewer')][string]$Phase = 'all',
    [string]$OutputRoot = (Join-Path $env:TEMP ('no1-t5-all01-' + [guid]::NewGuid().ToString('N')))
)
$ErrorActionPreference = 'Stop'
function Write-Utf8([string]$Path, [string]$Text) { [IO.File]::WriteAllText($Path, $Text, [Text.UTF8Encoding]::new($false)) }
$repo = Split-Path $PSScriptRoot -Parent
Set-Location $repo
$Php = (Resolve-Path $Php).Path
$NodeDirectory = (Resolve-Path $NodeDirectory).Path
$MariaDbBin = (Resolve-Path $MariaDbBin).Path
$ApacheRoot = (Resolve-Path $ApacheRoot).Path
$env:PATH = $NodeDirectory + ';' + $env:PATH
if ((& $Php -n -r 'echo PHP_VERSION;') -ne '8.6.0') { throw 'PHP 8.6.0 required.' }
if ((& node --version) -ne 'v26.14.0') { throw 'Node 26.14.0 required.' }
if ($DatabasePort -eq 3306) { throw 'Never use a development database port.' }
foreach ($port in @($DatabasePort,8000,8001,8002,8003,18000,18002,18074,18080,5173)) {
    if (Get-NetTCPConnection -LocalPort $port -State Listen -ErrorAction SilentlyContinue) { throw "Port $port already owned; do not stop another service." }
}
$OutputRoot = [IO.Path]::GetFullPath($OutputRoot)
if ($OutputRoot -eq $repo -or $OutputRoot.StartsWith($repo + [IO.Path]::DirectorySeparatorChar, [StringComparison]::OrdinalIgnoreCase)) { throw 'Private runtime/logs/datadir must be outside the repository.' }
if (Test-Path -LiteralPath $OutputRoot) { throw 'OutputRoot must not exist; never reuse a datadir.' }
New-Item -ItemType Directory -Path $OutputRoot | Out-Null
foreach ($folder in @('logs','sessions','screenshots','uploads')) { New-Item -ItemType Directory -Path (Join-Path $OutputRoot $folder) | Out-Null }
Write-Utf8 "$OutputRoot/owned-by-t5-acceptance" 'Disposable local T5 run'
Write-Utf8 "$OutputRoot/manifest.json" (@{port=$DatabasePort;source=(git rev-parse HEAD);phase=$Phase;started=(Get-Date -Format o)} | ConvertTo-Json)
$sourceHashes=foreach($file in @(git ls-files final-api final-frontend tests database)) {
    if(Test-Path -LiteralPath $file -PathType Leaf){ '{0}  {1}' -f (Get-FileHash -LiteralPath $file -Algorithm SHA256).Hash.ToLower(),$file }
}
Write-Utf8 "$OutputRoot/source-sha256.txt" ($sourceHashes -join "`n")
$api = Join-Path $OutputRoot 'api'
New-Item -ItemType Directory -Path $api | Out-Null
# Export tracked files only: do not inherit local mail settings, uploads, logs or symlinks.
foreach ($relative in @(git ls-files final-api)) {
    $source=Join-Path $repo $relative
    if ((Get-Item -LiteralPath $source).Attributes -band [IO.FileAttributes]::ReparsePoint) { throw 'Tracked API source must not be a link.' }
    $destination=Join-Path $OutputRoot ($relative -replace '^final-api/','api/')
    New-Item -ItemType Directory -Path (Split-Path $destination -Parent) -Force | Out-Null
    Copy-Item -LiteralPath $source -Destination $destination
}
# Keep only explicitly shipped seed fixtures in the new copy; never copy working uploads.
foreach ($group in @('avatar','device','borrow')) {
    $destination = Join-Path $api "web/$group"
    New-Item -ItemType Directory -Path $destination -Force | Out-Null
    foreach ($item in Get-ChildItem -LiteralPath $destination -File) {
        if ($item.Name -ne '.gitkeep') {
            $resolved = $item.FullName
            if (-not $resolved.StartsWith($api + [IO.Path]::DirectorySeparatorChar)) { throw 'Unsafe copy cleanup path.' }
            Remove-Item -LiteralPath $resolved
        }
    }
    Copy-Item -Path "$repo/database/fixtures/$group/seed-*.png" -Destination $destination
}
$ini = Join-Path $OutputRoot 'php.ini'
$ext = (Join-Path (Split-Path $Php) 'ext').Replace('\','/')
$private = $OutputRoot.Replace('\','/')
Write-Utf8 $ini @"
extension_dir="$ext"
extension=pdo_mysql
extension=mbstring
extension=fileinfo
extension=curl
extension=intl
date.timezone=Asia/Ho_Chi_Minh
session.save_path="$private/sessions"
upload_tmp_dir="$private/uploads"
sys_temp_dir="$private/uploads"
upload_max_filesize=8M
post_max_size=32M
max_file_uploads=20
memory_limit=256M
display_errors=Off
log_errors=On
error_log="$private/logs/php.log"
"@
$env:PHPRC = $ini
# This child-shell regression must never inherit a live SMTP/scheduler configuration.
Get-ChildItem Env: | Where-Object { $_.Name -like 'NO1_MAIL_*' -or $_.Name -like 'NO1_REMINDER_*' } | ForEach-Object { Remove-Item -LiteralPath ('Env:' + $_.Name) }
$env:NO1_TEST_USER='root'; $env:NO1_TEST_PASS=''
$env:NO1_TEST_API_ROOT=$api
$env:NO1_TEST_BASE_URL='http://127.0.0.1:8000/app/controller/devices.php'
$env:NO1_TEST_BASE_URL_2='http://127.0.0.1:8001/app/controller/devices.php'
$env:NO1_TEST_API_URL='http://127.0.0.1:8000/app/controller'
$env:NO1_PLAYWRIGHT_MODULE=(Resolve-Path $PlaywrightModule).Path
$env:NO1_CHROME_PATH=(Resolve-Path $Chrome).Path
$env:NO1_BROWSER_URL='http://127.0.0.1:5173'
$env:NO1_SCREENSHOTS=Join-Path $OutputRoot 'screenshots'
$servers=@(); $dbProcess=$null; $frontend=$null
$results=[Collections.Generic.List[object]]::new()
function Start-PrivateProcess($executable,$arguments,$name) {
    Start-Process -FilePath $executable -ArgumentList $arguments -PassThru -WindowStyle Hidden -RedirectStandardOutput "$OutputRoot/logs/$name.out.log" -RedirectStandardError "$OutputRoot/logs/$name.err.log"
}
function Wait-LocalPort([int]$port,$process) {
    $deadline=(Get-Date).AddSeconds(30)
    do {
        $process.Refresh()
        if ($process.HasExited) { throw "Private process exited before port $port became ready. See private logs." }
        if (Get-NetTCPConnection -LocalPort $port -State Listen -ErrorAction SilentlyContinue) { return }
        Start-Sleep -Milliseconds 200
    } while ((Get-Date) -lt $deadline)
    throw "Private port $port timed out."
}
function Fixture($action,$database) {
    & $Php -c $ini "$PSScriptRoot/t5_acceptance_fixture.php" $action $OutputRoot $database
    if ($LASTEXITCODE) { throw "Fixture $action/$database failed; see $OutputRoot/logs/php.log" }
}
function Run-Check($name,$exe,$arguments) {
    $log=Join-Path $OutputRoot "logs/$name.log"
    $start=Get-Date
    $commandError=$null
    try { & $exe @arguments 2>&1 | Out-File -LiteralPath $log -Encoding utf8 }
    catch { $commandError=$_; $_ | Out-File -LiteralPath $log -Encoding utf8 -Append }
    $exit=if($commandError){1}else{$LASTEXITCODE}
    $results.Add(@{name=$name;exit=$exit;seconds=[math]::Round(((Get-Date)-$start).TotalSeconds,2)})
    Write-Utf8 "$OutputRoot/results.json" (ConvertTo-Json -InputObject @($results.ToArray()))
    Write-Output "$name exit=$exit"
    if ($exit) { throw "Failed $name; inspect $log" }
}
function Stop-Api {
    if ($script:servers.Count -and $script:servers[0].ProcessName -eq 'httpd') {
        # Console Apache is not an installed Windows service: -k shutdown targets
        # Apache2.4 instead. Terminate only children of our recorded PID/config.
        $parentId=$script:servers[0].Id
        $children=@(Get-CimInstance Win32_Process | Where-Object { $_.ParentProcessId -eq $parentId -and $_.Name -eq 'httpd.exe' -and $_.CommandLine.Contains($OutputRoot) })
        if (-not $script:servers[0].HasExited) { Stop-Process -Id $parentId; $script:servers[0].WaitForExit(10000) | Out-Null; $script:servers[0].Refresh() }
        foreach($child in $children){ if(Get-Process -Id $child.ProcessId -ErrorAction SilentlyContinue){Stop-Process -Id $child.ProcessId} }
    }
    foreach ($process in $script:servers) { if (-not $process.HasExited) { Stop-Process -Id $process.Id; $process.WaitForExit(10000) | Out-Null } }
    $script:servers=@()
}
function Select-Database($database,[switch]$Cgi) {
    Stop-Api
    Fixture select $database
    $env:NO1_TEST_DSN="mysql:host=127.0.0.1;port=$DatabasePort;dbname=$database;charset=utf8mb4"
    $env:NO1_TEST_EXPECT_DATABASE=$database
    if ($Cgi) {
        $conf=Join-Path $OutputRoot 'httpd.conf'
        $apache=$ApacheRoot.Replace('\','/'); $doc=$api.Replace('\','/'); $phpDir=(Split-Path $Php).Replace('\','/')
        Write-Utf8 $conf @"
ServerRoot "$apache"
ServerName 127.0.0.1
Listen 127.0.0.1:8000
Listen 127.0.0.1:8001
Listen 127.0.0.1:18000
Listen 127.0.0.1:18080
LoadModule authz_core_module modules/mod_authz_core.so
LoadModule alias_module modules/mod_alias.so
LoadModule actions_module modules/mod_actions.so
LoadModule cgi_module modules/mod_cgi.so
LoadModule env_module modules/mod_env.so
LoadModule mime_module modules/mod_mime.so
TypesConfig conf/mime.types
PidFile "$private/httpd.pid"
ErrorLog "$private/logs/apache.log"
DocumentRoot "$doc"
LimitRequestBody 41943040
<Directory "$doc">
    Require all granted
    Options +ExecCGI
    AllowOverride None
</Directory>
ScriptAlias /php-cgi/ "$phpDir/"
<Directory "$phpDir">
    Require all granted
    Options +ExecCGI
</Directory>
Action application/x-httpd-php /php-cgi/php-cgi.exe
AddHandler application/x-httpd-php .php
SetEnv PHPRC "$private/php.ini"
"@
        $configCheck=Start-PrivateProcess "$ApacheRoot/bin/httpd.exe" @('-f',"`"$conf`"",'-t') 'apache-config'
        $configCheck.WaitForExit()
        if ($configCheck.ExitCode) { throw 'Private Apache configuration validation failed.' }
        $process=Start-PrivateProcess "$ApacheRoot/bin/httpd.exe" @('-f',"`"$conf`"",'-DFOREGROUND') 'apache'
        $script:servers=@($process); Wait-LocalPort 8000 $process
    } else {
        foreach ($port in @(8000,8001,8002,8003,18000,18002)) {
            $process=Start-PrivateProcess $Php @('-c',"`"$ini`"",'-S',"127.0.0.1:$port",'-t',"`"$api`"") "api-$port"
            $script:servers+= $process; Wait-LocalPort $port $process
        }
    }
}
function Php-Check($name,$file,[string[]]$extra=@()) { Run-Check $name $Php (@('-c',$ini,"$PSScriptRoot/$file.php")+$extra) }
function Browser-Check($name) { Run-Check "browser-$name" (Join-Path $NodeDirectory 'node.exe') @("$repo/final-frontend/tests/$name.browser.mjs") }
try {
    & "$MariaDbBin/mysql_install_db.exe" "--datadir=$OutputRoot/mysql" "--port=$DatabasePort" *> "$OutputRoot/logs/mysql-init.log"
    if ($LASTEXITCODE) { throw 'MariaDB initialization failed.' }
    $dbProcess=Start-PrivateProcess "$MariaDbBin/mysqld.exe" @('--no-defaults',"--basedir=`"$(Split-Path $MariaDbBin)`"","--datadir=`"$OutputRoot/mysql`"","--port=$DatabasePort",'--bind-address=127.0.0.1','--console') 'mariadb'
    Wait-LocalPort $DatabasePort $dbProcess
    $databases=@('final_course','final_course_c01','final_course_c02','final_course_c03','final_course_t4_b03','final_course_t4_c02','final_course_t4_c03','final_course_t5_c01','final_course_t5_c04','no1_t5_accounts')
    foreach($database in $databases) { Fixture create $database }
    $frontend=Start-PrivateProcess (Join-Path $NodeDirectory 'node.exe') @("`"$repo/final-frontend/node_modules/vite/bin/vite.js`"","`"$repo/final-frontend`"",'--host','127.0.0.1','--port','5173','--strictPort') 'vite'
    Wait-LocalPort 5173 $frontend
    if ($Phase -in @('all','accounts')) {
        Select-Database no1_t5_accounts
        foreach($suite in @('auth_check','login_logout_check','upload_check','mail_check','user_management_reset_check','register_activate_check','user_profile_check')) { Php-Check $suite $suite }
        $env:NO1_PROFILE_FIXTURE=Fixture profile-create no1_t5_accounts
        try { Browser-Check 'user-profile' } finally { Fixture profile-cleanup no1_t5_accounts; Remove-Item Env:NO1_PROFILE_FIXTURE }
        Fixture check no1_t5_accounts
    }
    if ($Phase -in @('all','catalog')) {
        Select-Database final_course
        Run-Check 'database-seed' $Php @('-c',$ini,"$repo/database/check.php")
        Fixture check final_course
        Select-Database final_course_c02
        Php-Check 'device-type-search' 'device_type_search_check'
        Fixture check final_course_c02
        Select-Database final_course_c03
        Php-Check 'device-type-create' 'device_type_create_check' @($api)
        Fixture check final_course_c03
        Select-Database final_course_c01
        Php-Check 'device-type-edit' 'device_type_edit_check' @($api)
        Browser-Check 'device-type-edit'
        Fixture check final_course_c01
        Select-Database final_course_t4_c02
        Php-Check 'user-device-search' 'user_device_search_check'
        Fixture check final_course_t4_c02
    }
    if ($Phase -in @('all','devices')) {
        Select-Database final_course_t4_b03 -Cgi
        $env:NO1_TEST_BASE_URL='http://127.0.0.1:8000/app/controller/classrooms.php'
        $env:NO1_CHECK_413='1'; $env:NO1_TEST_POST_LIMIT_BYTES='33554432'
        foreach($suite in @('classroom_check','classroom_create_check','classroom_update_check')) { Php-Check $suite $suite @($api) }
        Php-Check 'classroom-outcome' 'classroom_write_check'
        Browser-Check 'classroom-edit'
        $env:NO1_BROWSER_REAL='1'
        try { Run-Check 'browser-classroom-create' (Join-Path $NodeDirectory 'node.exe') @("$PSScriptRoot/classroom_create_browser.mjs") }
        finally { Remove-Item Env:NO1_BROWSER_REAL }
        $env:NO1_TEST_BASE_URL='http://127.0.0.1:8000/app/controller/devices.php'
        $env:NO1_CHECK_413='1'; $env:NO1_TEST_POST_LIMIT_BYTES='33554432'; $env:NO1_CHECK_10X2M='1'
        foreach($suite in @('device_create_edit_check','device_multi_image_check','b02_edge_check','history_check','history_csv_check')) { Php-Check $suite $suite @($api) }
        foreach($suite in @('device_outcome_check','loan_outcome_check')) { Php-Check $suite $suite }
        Remove-Item Env:NO1_CHECK_413; Remove-Item Env:NO1_CHECK_10X2M
        Browser-Check 'device-create-edit'
        Browser-Check 'device-multi-image-edit'
        Browser-Check 'history-csv'
        $env:NO1_ACCOUNT_FIXTURE=(& $Php -c $ini "$PSScriptRoot/t4_accounts_browser_fixture.php" $api create)
        if($LASTEXITCODE){throw 'Account fixture failed'}
        $accountFixture=$env:NO1_ACCOUNT_FIXTURE | ConvertFrom-Json
        try { Browser-Check 't4-accounts' }
        finally { & $Php -c $ini "$PSScriptRoot/t4_accounts_browser_fixture.php" $api cleanup $accountFixture.active.id $accountFixture.pending.id; if($LASTEXITCODE){throw 'Account cleanup failed'} }
        Fixture check final_course_t4_b03
    }
    if ($Phase -in @('all','device-search')) {
        Select-Database final_course_t4_b03 -Cgi
        $env:NO1_TEST_BASE_URL='http://127.0.0.1:8000/app/controller/devices.php'
        Php-Check 'device-search' 'device_check' @($api)
        Fixture check final_course_t4_b03
    }
    if ($Phase -in @('all','loans')) {
        Select-Database final_course_t4_c03 -Cgi
        Php-Check 'loan-http-races' 'loan_check' @($api)
        Php-Check 'loan-cgi-limits' 'borrow_upload_limit_check' @($api)
        $env:NO1_BORROW_FIXTURE=(& $Php -c $ini "$PSScriptRoot/borrow_popup_fixture.php" $api create 't5-borrow-0123456789abcdef')
        if($LASTEXITCODE){throw 'Popup fixture failed'}
        try { Browser-Check 'borrow-popup'; Browser-Check 'return-popup' }
        finally { & $Php -c $ini "$PSScriptRoot/borrow_popup_fixture.php" $api cleanup 't5-borrow-0123456789abcdef'; if($LASTEXITCODE){throw 'Popup cleanup failed'} }
        try { Browser-Check 'loan' } finally { Fixture loan-browser-cleanup final_course_t4_c03 }
        Fixture check final_course_t4_c03
    }
    if ($Phase -in @('all','viewer')) {
        Select-Database final_course_t4_c03 -Cgi
        $env:NO1_BORROW_FIXTURE=(& $Php -c $ini "$PSScriptRoot/borrow_popup_fixture.php" $api create 't5-borrow-0123456789abcdef')
        if($LASTEXITCODE){throw 'Viewer fixture failed'}
        try { Browser-Check 'image-viewer' }
        finally { & $Php -c $ini "$PSScriptRoot/borrow_popup_fixture.php" $api cleanup 't5-borrow-0123456789abcdef'; if($LASTEXITCODE){throw 'Viewer cleanup failed'} }
        Fixture check final_course_t4_c03
    }
    if ($Phase -in @('all','overview')) {
        Select-Database final_course_t5_c01
        Php-Check 'admin-overview' 'admin_overview_check' @($api)
        $env:NO1_OVERVIEW_TAG='t5-overview-0123456789abcdef'
        & $Php -c $ini "$PSScriptRoot/admin_overview_browser_fixture.php" $api create $env:NO1_OVERVIEW_TAG | Out-Null
        if($LASTEXITCODE){throw 'Overview fixture failed'}
        try { Browser-Check 'admin-overview' }
        finally { & $Php -c $ini "$PSScriptRoot/admin_overview_browser_fixture.php" $api cleanup $env:NO1_OVERVIEW_TAG; if($LASTEXITCODE){throw 'Overview cleanup failed'} }
        Fixture check final_course_t5_c01
    }
    if ($Phase -in @('all','reminder')) {
        Select-Database final_course_t5_c04
        Php-Check 'reminder-regression' 'overdue_reminder_check'
        Php-Check 'reminder-cli' 'overdue_reminder_cli_check' @($api)
        Fixture check final_course_t5_c04
    }
    $manifest=Get-Content -LiteralPath "$OutputRoot/manifest.json" -Raw | ConvertFrom-Json
    $manifest | Add-Member -NotePropertyName completed -NotePropertyValue (Get-Date -Format o)
    $manifest | Add-Member -NotePropertyName suiteCount -NotePropertyValue $results.Count
    Write-Utf8 "$OutputRoot/manifest.json" ($manifest | ConvertTo-Json)
    Write-Output "T5 regression phase=$Phase passed ($($results.Count) suites). Private evidence: $OutputRoot"
} finally {
    try { Stop-Api }
    finally {
        try {
            if($frontend -and -not $frontend.HasExited){Stop-Process -Id $frontend.Id; $frontend.WaitForExit(10000) | Out-Null}
        } finally {
            if($dbProcess -and -not $dbProcess.HasExited){
                & "$MariaDbBin/mysqladmin.exe" --protocol=TCP --host=127.0.0.1 "--port=$DatabasePort" --user=root shutdown *> "$OutputRoot/logs/mysql-shutdown.log"
                if($LASTEXITCODE){Write-Warning 'Private DB shutdown failed; inspect process before manual cleanup.'}
                else {$dbProcess.WaitForExit(10000) | Out-Null}
            }
            Write-Output "Run artifacts retained outside Git: $OutputRoot"
        }
    }
}
