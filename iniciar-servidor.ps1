# Script PowerShell para iniciar o servidor Laravel e abrir no navegador
# Windows Server 2019

Write-Host "========================================" -ForegroundColor Cyan
Write-Host "  Iniciando Servidor Laravel" -ForegroundColor Cyan
Write-Host "  Sistema de Chamados" -ForegroundColor Cyan
Write-Host "========================================" -ForegroundColor Cyan
Write-Host ""

# Verificar se .env existe
if (-not (Test-Path .env)) {
    Write-Host "Arquivo .env não encontrado. Criando a partir do env.example..." -ForegroundColor Yellow
    if (Test-Path env.example) {
        Copy-Item env.example .env
        Write-Host "Arquivo .env criado com sucesso!" -ForegroundColor Green
    } else {
        Write-Host "ERRO: Arquivo env.example não encontrado!" -ForegroundColor Red
        exit 1
    }
    Write-Host ""
}

# Verificar se APP_KEY está configurado
$envContent = Get-Content .env -Raw
if ($envContent -match "APP_KEY=\s*$" -or $envContent -notmatch "APP_KEY=") {
    Write-Host "Gerando chave da aplicação..." -ForegroundColor Yellow
    php artisan key:generate
    if ($LASTEXITCODE -ne 0) {
        Write-Host "AVISO: Não foi possível gerar a chave. Verifique se o PHP está instalado." -ForegroundColor Yellow
    }
    Write-Host ""
}

# Verificar se vendor existe
if (-not (Test-Path vendor)) {
    Write-Host "Instalando dependências PHP..." -ForegroundColor Yellow
    composer install
    if ($LASTEXITCODE -ne 0) {
        Write-Host "ERRO: Não foi possível instalar dependências PHP" -ForegroundColor Red
        exit 1
    }
    Write-Host ""
}

# Verificar se node_modules existe
if (-not (Test-Path node_modules)) {
    Write-Host "Instalando dependências Node.js..." -ForegroundColor Yellow
    npm install
    if ($LASTEXITCODE -ne 0) {
        Write-Host "ERRO: Não foi possível instalar dependências Node.js" -ForegroundColor Red
        exit 1
    }
    Write-Host ""
}

# Compilar assets
Write-Host "Compilando assets..." -ForegroundColor Yellow
npm run build
if ($LASTEXITCODE -ne 0) {
    Write-Host "AVISO: Não foi possível compilar assets. Continuando mesmo assim..." -ForegroundColor Yellow
}
Write-Host ""

# Garantir uso dos assets compilados quando o Vite nao estiver ativo
if (Test-Path public\hot) {
    Write-Host "Removendo arquivo public/hot para usar assets compilados..." -ForegroundColor Yellow
    Remove-Item public\hot -Force
    Write-Host "Arquivo public/hot removido." -ForegroundColor Green
    Write-Host ""
}
# Verificar conexão com banco de dados
Write-Host "Verificando conexão com banco de dados..." -ForegroundColor Yellow
php artisan migrate:status 2>$null | Out-Null
if ($LASTEXITCODE -ne 0) {
    Write-Host "AVISO: Problema ao conectar com o banco de dados." -ForegroundColor Yellow
    Write-Host "Certifique-se de que o MySQL está rodando e o .env está configurado corretamente." -ForegroundColor Yellow
    Write-Host ""
    $resposta = Read-Host "Deseja tentar rodar as migrations mesmo assim? (S/N)"
    if ($resposta -eq "S" -or $resposta -eq "s") {
        php artisan migrate --force
    }
} else {
    Write-Host "Banco de dados conectado com sucesso!" -ForegroundColor Green
}
Write-Host ""

# Limpar cache
Write-Host "Limpando cache..." -ForegroundColor Yellow
php artisan config:clear 2>$null | Out-Null
php artisan cache:clear 2>$null | Out-Null
php artisan route:clear 2>$null | Out-Null
php artisan view:clear 2>$null | Out-Null
Write-Host "Cache limpo!" -ForegroundColor Green
Write-Host ""

# Iniciar servidor e abrir navegador
Write-Host "========================================" -ForegroundColor Cyan
Write-Host "  Iniciando servidor..." -ForegroundColor Cyan
Write-Host "  O servidor estará disponível em:" -ForegroundColor Cyan
Write-Host "  http://localhost:8000" -ForegroundColor Cyan
Write-Host "========================================" -ForegroundColor Cyan
Write-Host ""
Write-Host "Pressione Ctrl+C para parar o servidor" -ForegroundColor Yellow
Write-Host ""

# Abrir navegador após 3 segundos
Start-Job -ScriptBlock {
    Start-Sleep -Seconds 3
    Start-Process "http://localhost:8000"
} | Out-Null

# Iniciar servidor Laravel
php artisan serve

