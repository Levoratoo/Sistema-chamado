<#
.SYNOPSIS
Executa deploy de producao para o Sistema de Chamados.

.DESCRIPTION
Aplica boas praticas basicas de deploy Laravel:
- maintenance mode durante alteracoes
- install de dependencias para producao
- build de assets
- migrate com --force
- cache de configuracao/rotas/views/eventos
#>

param(
    [switch]$SkipComposer,
    [switch]$SkipNpm,
    [switch]$SkipMigrate,
    [switch]$NoDown,
    [switch]$Force
)

Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'

$repoRoot = Resolve-Path -Path (Join-Path $PSScriptRoot '..')
Set-Location $repoRoot

function Get-EnvValue {
    param(
        [string]$Path,
        [string]$Key
    )

    if (-not (Test-Path $Path)) {
        return ''
    }

    $line = Get-Content $Path |
        Where-Object { $_ -match "^\s*$Key\s*=" } |
        Select-Object -Last 1

    if (-not $line) {
        return ''
    }

    $value = ($line -replace "^\s*$Key\s*=\s*", '').Trim()
    if (($value.StartsWith('"') -and $value.EndsWith('"')) -or ($value.StartsWith("'") -and $value.EndsWith("'"))) {
        $value = $value.Substring(1, $value.Length - 2)
    }

    return $value
}

function Invoke-External {
    param(
        [string]$Exe,
        [string[]]$Args,
        [string]$Description
    )

    Write-Host "[*] $Description" -ForegroundColor Cyan
    & $Exe @Args
    if ($LASTEXITCODE -ne 0) {
        throw "Falha ao executar: $Exe $($Args -join ' ')"
    }
}

if (-not (Test-Path '.env')) {
    throw "Arquivo .env nao encontrado na raiz do projeto."
}

$appEnv = (Get-EnvValue -Path '.env' -Key 'APP_ENV').ToLowerInvariant()
if (-not $Force -and $appEnv -ne 'production') {
    throw "APP_ENV atual e '$appEnv'. Ajuste para production ou use -Force se for um teste controlado."
}

$composerExe = ''
$composerArgsPrefix = @()

if (Test-Path 'bin\composer') {
    $composerExe = 'php'
    $composerArgsPrefix = @('bin/composer')
} elseif (Get-Command composer -ErrorAction SilentlyContinue) {
    $composerExe = 'composer'
    $composerArgsPrefix = @()
} else {
    throw "Composer nao encontrado (nem em bin\\composer nem no PATH)."
}

$npmExe = ''
if (Get-Command npm -ErrorAction SilentlyContinue) {
    $npmExe = 'npm'
} elseif (Test-Path 'node-v20.18.1-win-x64\npm.cmd') {
    $npmExe = 'node-v20.18.1-win-x64\npm.cmd'
} else {
    throw "NPM nao encontrado (nem no PATH nem em node-v20.18.1-win-x64\\npm.cmd)."
}

$appPutDown = $false
$appRestored = $false

try {
    if (-not $NoDown) {
        Invoke-External -Exe 'php' -Args @('artisan', 'down', '--retry=60') -Description 'Ativando maintenance mode'
        $appPutDown = $true
    }

    Invoke-External -Exe 'php' -Args @('artisan', 'optimize:clear') -Description 'Limpando caches antigos'

    if (-not $SkipComposer) {
        $composerArgs = $composerArgsPrefix + @('install', '--no-dev', '--optimize-autoloader', '--no-interaction', '--prefer-dist')
        Invoke-External -Exe $composerExe -Args $composerArgs -Description 'Instalando dependencias PHP (producao)'
    }

    if (-not $SkipNpm) {
        if (Test-Path 'package-lock.json') {
            Invoke-External -Exe $npmExe -Args @('ci', '--no-audit', '--no-fund') -Description 'Instalando dependencias front-end via npm ci'
        } else {
            Invoke-External -Exe $npmExe -Args @('install', '--no-audit', '--no-fund') -Description 'Instalando dependencias front-end via npm install'
        }
        Invoke-External -Exe $npmExe -Args @('run', 'build') -Description 'Gerando build de assets'
    }

    if (-not $SkipMigrate) {
        Invoke-External -Exe 'php' -Args @('artisan', 'migrate', '--force') -Description 'Aplicando migrations'
    }

    Invoke-External -Exe 'php' -Args @('artisan', 'config:cache') -Description 'Cacheando configuracoes'
    Invoke-External -Exe 'php' -Args @('artisan', 'route:cache') -Description 'Cacheando rotas'
    Invoke-External -Exe 'php' -Args @('artisan', 'view:cache') -Description 'Cacheando views'
    Invoke-External -Exe 'php' -Args @('artisan', 'event:cache') -Description 'Cacheando eventos'

    if ($appPutDown) {
        Invoke-External -Exe 'php' -Args @('artisan', 'up') -Description 'Desativando maintenance mode'
        $appRestored = $true
    }

    Write-Host ""
    Write-Host "Deploy finalizado com sucesso." -ForegroundColor Green
    Write-Host "Proximo passo: subir workers de fila em processo dedicado." -ForegroundColor Yellow
    Write-Host "Exemplo: powershell -ExecutionPolicy Bypass -File scripts/start-queue-worker.ps1" -ForegroundColor Gray
} finally {
    if ($appPutDown -and -not $appRestored) {
        Write-Host ""
        Write-Host "[!] Tentando reabrir aplicacao apos falha..." -ForegroundColor Yellow
        try {
            & php artisan up | Out-Null
            Write-Host "[!] Aplicacao reativada." -ForegroundColor Yellow
        } catch {
            Write-Host "[!] Falha ao reativar automaticamente. Execute manualmente: php artisan up" -ForegroundColor Red
        }
    }
}
