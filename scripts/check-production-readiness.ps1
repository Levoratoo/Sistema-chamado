<#
.SYNOPSIS
Valida configuracoes basicas de prontidao para producao.

.DESCRIPTION
Executa uma varredura de configuracao no .env e no ambiente PHP para reduzir
risco de deploy em carga alta.
#>

param(
    [string]$EnvPath = '.env'
)

Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'

if (-not (Test-Path $EnvPath)) {
    throw "Arquivo de ambiente nao encontrado em: $EnvPath"
}

function Parse-EnvFile {
    param([string]$Path)

    $map = @{}
    foreach ($rawLine in Get-Content $Path) {
        $line = $rawLine.Trim()
        if ([string]::IsNullOrWhiteSpace($line) -or $line.StartsWith('#')) {
            continue
        }

        $separator = $line.IndexOf('=')
        if ($separator -lt 1) {
            continue
        }

        $key = $line.Substring(0, $separator).Trim()
        $value = $line.Substring($separator + 1).Trim()

        if (($value.StartsWith('"') -and $value.EndsWith('"')) -or ($value.StartsWith("'") -and $value.EndsWith("'"))) {
            $value = $value.Substring(1, $value.Length - 2)
        }

        $map[$key] = $value
    }

    return $map
}

function Get-EnvValue {
    param(
        [hashtable]$Map,
        [string]$Key,
        [string]$Default = ''
    )

    if ($Map.ContainsKey($Key)) {
        return [string]$Map[$Key]
    }

    return $Default
}

function New-Check {
    param(
        [string]$Name,
        [string]$Current,
        [string]$Expected,
        [bool]$Pass,
        [string]$Severity = 'ERROR',
        [string]$Hint = ''
    )

    return [pscustomobject]@{
        Status = if ($Pass) { 'OK' } else { 'FAIL' }
        Severity = $Severity
        Check = $Name
        Current = $Current
        Expected = $Expected
        Hint = $Hint
        Pass = $Pass
    }
}

function Test-WriteAccess {
    param([string]$Path)

    if (-not (Test-Path $Path)) {
        return $false
    }

    $testFile = Join-Path $Path (".perm-test-" + [guid]::NewGuid().ToString('N') + ".tmp")
    try {
        Set-Content -Path $testFile -Value 'ok' -Encoding ASCII
        Remove-Item $testFile -Force
        return $true
    } catch {
        return $false
    }
}

$envMap = Parse-EnvFile -Path $EnvPath
$checks = @()

$appEnv = (Get-EnvValue -Map $envMap -Key 'APP_ENV' -Default 'local').ToLowerInvariant()
$checks += New-Check -Name 'APP_ENV' -Current $appEnv -Expected 'production' -Pass ($appEnv -eq 'production') -Hint 'Use APP_ENV=production no servidor final.'

$appDebug = (Get-EnvValue -Map $envMap -Key 'APP_DEBUG' -Default 'true').ToLowerInvariant()
$checks += New-Check -Name 'APP_DEBUG' -Current $appDebug -Expected 'false' -Pass ($appDebug -eq 'false') -Hint 'APP_DEBUG=true aumenta risco de vazamento de dados.'

$appUrl = Get-EnvValue -Map $envMap -Key 'APP_URL' -Default ''
$isPublicUrl = -not (
    [string]::IsNullOrWhiteSpace($appUrl) -or
    $appUrl -match 'localhost' -or
    $appUrl -match '127\.0\.0\.1'
)
$checks += New-Check -Name 'APP_URL' -Current $appUrl -Expected 'URL corporativa final (https://...)' -Pass $isPublicUrl -Hint 'Mantenha o mesmo link usado pelos usuarios.'

$dbConnection = (Get-EnvValue -Map $envMap -Key 'DB_CONNECTION' -Default '').ToLowerInvariant()
$checks += New-Check -Name 'DB_CONNECTION' -Current $dbConnection -Expected 'mysql' -Pass ($dbConnection -eq 'mysql') -Hint 'Para 2k usuarios, evite sqlite/local.'

$queueConnection = (Get-EnvValue -Map $envMap -Key 'QUEUE_CONNECTION' -Default 'sync').ToLowerInvariant()
$checks += New-Check -Name 'QUEUE_CONNECTION' -Current $queueConnection -Expected 'database ou redis' -Pass ($queueConnection -ne 'sync') -Hint 'Sync bloqueia requests sob carga.'

$sessionDriver = (Get-EnvValue -Map $envMap -Key 'SESSION_DRIVER' -Default 'file').ToLowerInvariant()
$checks += New-Check -Name 'SESSION_DRIVER' -Current $sessionDriver -Expected 'database ou redis' -Pass ($sessionDriver -ne 'file') -Hint 'File nao escala bem com alta concorrencia.'

$cacheStore = (Get-EnvValue -Map $envMap -Key 'CACHE_STORE' -Default (Get-EnvValue -Map $envMap -Key 'CACHE_DRIVER' -Default 'file')).ToLowerInvariant()
$checks += New-Check -Name 'CACHE_STORE' -Current $cacheStore -Expected 'database ou redis' -Pass ($cacheStore -ne 'file') -Severity 'WARN' -Hint 'Cache em arquivo limita throughput.'

$secureCookie = (Get-EnvValue -Map $envMap -Key 'SESSION_SECURE_COOKIE' -Default 'false').ToLowerInvariant()
$checks += New-Check -Name 'SESSION_SECURE_COOKIE' -Current $secureCookie -Expected 'true (se HTTPS)' -Pass ($secureCookie -eq 'true') -Severity 'WARN' -Hint 'Recomendado para ambiente com HTTPS.'

$extensions = @{}
try {
    $extOutput = & php -m
    foreach ($extLine in $extOutput) {
        $name = $extLine.Trim().ToLowerInvariant()
        if (-not [string]::IsNullOrWhiteSpace($name)) {
            $extensions[$name] = $true
        }
    }
} catch {
    $checks += New-Check -Name 'PHP executavel' -Current 'nao encontrado' -Expected 'php no PATH' -Pass $false -Hint 'Instale PHP 8.2+ e garanta PATH.'
}

$requiredExtensions = @('pdo_mysql', 'mbstring', 'openssl', 'fileinfo', 'gd')
foreach ($requiredExt in $requiredExtensions) {
    $isLoaded = $extensions.ContainsKey($requiredExt)
    $extensionState = if ($isLoaded) { 'loaded' } else { 'missing' }
    $checks += New-Check -Name ("Extensao PHP: $requiredExt") -Current $extensionState -Expected 'loaded' -Pass $isLoaded -Hint "Habilite extension=$requiredExt no php.ini."
}

$storageWritable = Test-WriteAccess -Path 'storage'
$storageState = if ($storageWritable) { 'ok' } else { 'falha' }
$checks += New-Check -Name 'Permissao de escrita: storage/' -Current $storageState -Expected 'ok' -Pass $storageWritable -Hint 'A aplicacao precisa gravar logs/sessoes/arquivos.'

$bootstrapWritable = Test-WriteAccess -Path 'bootstrap/cache'
$bootstrapState = if ($bootstrapWritable) { 'ok' } else { 'falha' }
$checks += New-Check -Name 'Permissao de escrita: bootstrap/cache' -Current $bootstrapState -Expected 'ok' -Pass $bootstrapWritable -Hint 'Laravel usa esse diretorio para caches otimizados.'

try {
    & php artisan migrate:status --no-ansi | Out-Null
    $dbIsReachable = $LASTEXITCODE -eq 0
} catch {
    $dbIsReachable = $false
}
$dbState = if ($dbIsReachable) { 'ok' } else { 'falha' }
$checks += New-Check -Name 'Conexao com banco (artisan migrate:status)' -Current $dbState -Expected 'ok' -Pass $dbIsReachable -Hint 'Valide DB_HOST/DB_PORT/DB_DATABASE/DB_USERNAME/DB_PASSWORD.'

Write-Host ""
Write-Host "=== Production Readiness Check ===" -ForegroundColor Cyan
$checks | Select-Object Status, Severity, Check, Current, Expected, Hint | Format-Table -AutoSize

$errorCount = ($checks | Where-Object { -not $_.Pass -and $_.Severity -eq 'ERROR' }).Count
$warnCount = ($checks | Where-Object { -not $_.Pass -and $_.Severity -eq 'WARN' }).Count

Write-Host ""
Write-Host ("Resumo: {0} erro(s), {1} aviso(s)." -f $errorCount, $warnCount) -ForegroundColor Yellow

if ($errorCount -gt 0) {
    exit 1
}

exit 0
