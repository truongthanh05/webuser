param(
    [ValidateRange(1024, 65535)][int]$Port = 8792,
    [string]$PhpPath = 'php'
)
$ErrorActionPreference = 'Stop'
Set-Location -LiteralPath $PSScriptRoot

function Invoke-Checked([string]$Program, [string[]]$Arguments) {
    & $Program @Arguments
    if ($LASTEXITCODE -ne 0) { throw "$Program failed with exit code $LASTEXITCODE" }
}

if ($Port -in @(8790, 14445, 3306)) { throw 'Cong nay danh cho Web Admin, game hoac MariaDB. Web User dung 8792.' }
if (-not (Get-Command $PhpPath -ErrorAction SilentlyContinue)) { throw "Khong tim thay PHP: $PhpPath. VPS dung C:\PHP\php.exe." }
if (-not (Test-Path -LiteralPath '.env')) { throw 'Thieu .env. Xem docs/DEPLOY_WINDOWS_VPS.md; script khong tu tao cau hinh.' }
if (-not (Test-Path -LiteralPath 'vendor/autoload.php')) { throw 'Thieu vendor. Chay composer install truoc.' }
if (-not (Test-Path -LiteralPath 'public/build/manifest.json')) { throw 'Thieu build. Chay npm.cmd ci va npm.cmd run build truoc.' }
$portalEnv = Get-Content -LiteralPath '.env' -Raw
if ($portalEnv -notmatch '(?m)^APP_KEY=["'']?[^\s"'']+') { throw 'Thieu APP_KEY. Chi tao khoa mot lan khi cai moi; khong doi khoa khi cap nhat.' }
Write-Host "Web User: http://127.0.0.1:$Port" -ForegroundColor Green
Write-Host 'Chi chay thu. Ctrl+C de dung. Production dung IIS/FastCGI.'
Invoke-Checked $PhpPath @('artisan', 'serve', '--host=127.0.0.1', "--port=$Port", '--tries=1')
