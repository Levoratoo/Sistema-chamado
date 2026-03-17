# Script PowerShell para iniciar o servidor Laravel
# Execute: .\subir-servidor.ps1

Write-Host "========================================" -ForegroundColor Cyan
Write-Host "  Iniciando Servidor Laravel" -ForegroundColor Cyan
Write-Host "  Sistema de Chamados" -ForegroundColor Cyan
Write-Host "========================================" -ForegroundColor Cyan
Write-Host ""

# Verificar se esta no diretorio correto
$currentDir = Get-Location
Write-Host "Diretorio atual: $currentDir" -ForegroundColor Yellow
Write-Host ""

# Verificar se PHP esta instalado
Write-Host "Verificando PHP..." -ForegroundColor Yellow
try {
    $phpPath = Get-Command php -ErrorAction Stop | Select-Object -ExpandProperty Source
    Write-Host "  OK PHP encontrado em: $phpPath" -ForegroundColor Green
    $phpVersion = php --version 2>$null | Select-Object -First 1
    Write-Host "  Versao: $phpVersion" -ForegroundColor Green
} catch {
    Write-Host "  ERRO PHP nao encontrado no PATH!" -ForegroundColor Red
    Write-Host ""
    Write-Host "Solucoes possiveis:" -ForegroundColor Yellow
    Write-Host "1. Instale o PHP usando: choco install php -y" -ForegroundColor White
    Write-Host "2. Ou adicione o PHP ao PATH manualmente" -ForegroundColor White
    Write-Host "3. Ou reinicie o PowerShell apos instalar o PHP" -ForegroundColor White
    Write-Host ""
    exit 1
}
Write-Host ""

# Verificar se Composer esta instalado
Write-Host "Verificando Composer..." -ForegroundColor Yellow
try {
    $composerPath = Get-Command composer -ErrorAction Stop | Select-Object -ExpandProperty Source
    Write-Host "  OK Composer encontrado" -ForegroundColor Green
} catch {
    Write-Host "  AVISO Composer nao encontrado (pode nao ser necessario se vendor ja existir)" -ForegroundColor Yellow
}
Write-Host ""

# Criar .env se nao existir
Write-Host "Verificando arquivo .env..." -ForegroundColor Yellow
if (-not (Test-Path .env)) {
    if (Test-Path env.example) {
        Write-Host "  Criando .env a partir do env.example..." -ForegroundColor Yellow
        Copy-Item env.example .env
        Write-Host "  OK Arquivo .env criado" -ForegroundColor Green
    } else {
        Write-Host "  AVISO Arquivo env.example nao encontrado" -ForegroundColor Yellow
    }
} else {
    Write-Host "  OK Arquivo .env ja existe" -ForegroundColor Green
}
Write-Host ""

# Verificar se APP_KEY esta configurado
Write-Host "Verificando chave da aplicacao..." -ForegroundColor Yellow
$envContent = Get-Content .env -Raw -ErrorAction SilentlyContinue
if ($envContent -and ($envContent -match "APP_KEY=\s*$" -or $envContent -notmatch "APP_KEY=")) {
    Write-Host "  Gerando chave da aplicacao..." -ForegroundColor Yellow
    php artisan key:generate --force 2>&1 | Out-Null
    if ($LASTEXITCODE -eq 0) {
        Write-Host "  OK Chave gerada com sucesso" -ForegroundColor Green
    } else {
        Write-Host "  AVISO Nao foi possivel gerar a chave automaticamente" -ForegroundColor Yellow
    }
} else {
    Write-Host "  OK Chave ja esta configurada" -ForegroundColor Green
}
Write-Host ""

# Garantir uso dos assets compilados quando o Vite nao estiver ativo
if (Test-Path public\hot) {
    Write-Host "Removendo arquivo public/hot para usar assets compilados..." -ForegroundColor Yellow
    Remove-Item public\hot -Force
    Write-Host "Arquivo public/hot removido." -ForegroundColor Green
    Write-Host ""
}

# Limpar cache
Write-Host "Limpando cache..." -ForegroundColor Yellow
php artisan config:clear 2>&1 | Out-Null
php artisan cache:clear 2>&1 | Out-Null
php artisan route:clear 2>&1 | Out-Null
php artisan view:clear 2>&1 | Out-Null
Write-Host "  OK Cache limpo" -ForegroundColor Green
Write-Host ""

# Verificar se vendor existe
if (-not (Test-Path vendor)) {
    Write-Host "AVISO: Diretorio 'vendor' nao encontrado!" -ForegroundColor Yellow
    Write-Host "  Execute: composer install" -ForegroundColor White
    Write-Host ""
}

# Verificar se node_modules existe
if (-not (Test-Path node_modules)) {
    Write-Host "AVISO: Diretorio 'node_modules' nao encontrado!" -ForegroundColor Yellow
    Write-Host "  Execute: npm install" -ForegroundColor White
    Write-Host ""
}

# Iniciar servidor
Write-Host "========================================" -ForegroundColor Cyan
Write-Host "  Iniciando servidor..." -ForegroundColor Cyan
Write-Host "  URL: http://localhost:8000" -ForegroundColor Cyan
Write-Host "========================================" -ForegroundColor Cyan
Write-Host ""
Write-Host "Pressione Ctrl+C para parar o servidor" -ForegroundColor Yellow
Write-Host ""

# Abrir navegador apos 3 segundos
Start-Job -ScriptBlock {
    Start-Sleep -Seconds 3
    try {
        Start-Process "http://localhost:8000"
    } catch {
        Write-Host "Nao foi possivel abrir o navegador automaticamente" -ForegroundColor Yellow
    }
} | Out-Null

# Iniciar servidor Laravel
php artisan serve
