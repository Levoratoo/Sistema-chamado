<#
.SYNOPSIS
Inicia worker de fila para processamento assíncrono.

.DESCRIPTION
Use este script em produção quando QUEUE_CONNECTION estiver em database/redis.
Execute em janela/processo dedicado (ou como serviço).
#>

param(
    [string]$Queue = 'default',
    [int]$Sleep = 1,
    [int]$Tries = 3,
    [int]$Timeout = 120,
    [int]$MaxJobs = 1000,
    [int]$MaxTime = 3600
)

Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'

$repoRoot = Resolve-Path -Path (Join-Path $PSScriptRoot '..')
Set-Location $repoRoot

Write-Host "Iniciando queue worker..." -ForegroundColor Cyan
Write-Host "Queue: $Queue | Sleep: $Sleep | Tries: $Tries | Timeout: $Timeout" -ForegroundColor Gray
Write-Host "Pressione Ctrl+C para parar." -ForegroundColor Yellow
Write-Host ""

& php artisan queue:work `
    --queue=$Queue `
    --sleep=$Sleep `
    --tries=$Tries `
    --timeout=$Timeout `
    --max-jobs=$MaxJobs `
    --max-time=$MaxTime `
    --verbose
