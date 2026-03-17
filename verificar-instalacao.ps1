# Script de Verificação de Requisitos - Sistema de Chamados
# Execute: .\verificar-instalacao.ps1

Write-Host "========================================" -ForegroundColor Cyan
Write-Host "  Verificação de Requisitos" -ForegroundColor Cyan
Write-Host "  Sistema de Chamados" -ForegroundColor Cyan
Write-Host "========================================" -ForegroundColor Cyan
Write-Host ""

$requisitos = @{
    "PHP 8.2+" = $false
    "Composer" = $false
    "Node.js 18+" = $false
    "NPM" = $false
    "MySQL 8.0+" = $false
    "Docker" = $false
    "Docker Compose" = $false
}

# Verificar PHP
Write-Host "Verificando PHP..." -ForegroundColor Yellow
try {
    $phpVersion = php --version 2>$null
    if ($phpVersion) {
        $phpMajor = [int]($phpVersion -split ' ')[1].Split('.')[0]
        $phpMinor = [int]($phpVersion -split ' ')[1].Split('.')[1]
        if ($phpMajor -ge 8 -and $phpMinor -ge 2) {
            Write-Host "  ✓ PHP encontrado: $($phpVersion.Split("`n")[0])" -ForegroundColor Green
            $requisitos["PHP 8.2+"] = $true
            
            # Verificar extensões PHP
            Write-Host "  Verificando extensões PHP..." -ForegroundColor Yellow
            $extensoes = @("pdo_mysql", "mbstring", "exif", "pcntl", "bcmath", "gd", "zip", "curl", "xml", "openssl")
            foreach ($ext in $extensoes) {
                $check = php -m 2>$null | Select-String -Pattern "^$ext$"
                if ($check) {
                    Write-Host "    ✓ $ext" -ForegroundColor Green
                } else {
                    Write-Host "    ✗ $ext (FALTANDO)" -ForegroundColor Red
                }
            }
        } else {
            Write-Host "  ✗ PHP versão insuficiente (necessário 8.2+)" -ForegroundColor Red
        }
    }
} catch {
    Write-Host "  ✗ PHP não encontrado" -ForegroundColor Red
}

Write-Host ""

# Verificar Composer
Write-Host "Verificando Composer..." -ForegroundColor Yellow
try {
    $composerVersion = composer --version 2>$null
    if ($composerVersion) {
        Write-Host "  ✓ Composer encontrado: $($composerVersion.Split("`n")[0])" -ForegroundColor Green
        $requisitos["Composer"] = $true
    }
} catch {
    Write-Host "  ✗ Composer não encontrado" -ForegroundColor Red
}

Write-Host ""

# Verificar Node.js
Write-Host "Verificando Node.js..." -ForegroundColor Yellow
try {
    $nodeVersion = node --version 2>$null
    if ($nodeVersion) {
        $nodeMajor = [int]($nodeVersion -replace 'v', '').Split('.')[0]
        if ($nodeMajor -ge 18) {
            Write-Host "  ✓ Node.js encontrado: $nodeVersion" -ForegroundColor Green
            $requisitos["Node.js 18+"] = $true
        } else {
            Write-Host "  ✗ Node.js versão insuficiente (necessário 18+)" -ForegroundColor Red
        }
    }
} catch {
    Write-Host "  ✗ Node.js não encontrado" -ForegroundColor Red
}

Write-Host ""

# Verificar NPM
Write-Host "Verificando NPM..." -ForegroundColor Yellow
try {
    $npmVersion = npm --version 2>$null
    if ($npmVersion) {
        Write-Host "  ✓ NPM encontrado: v$npmVersion" -ForegroundColor Green
        $requisitos["NPM"] = $true
    }
} catch {
    Write-Host "  ✗ NPM não encontrado" -ForegroundColor Red
}

Write-Host ""

# Verificar MySQL
Write-Host "Verificando MySQL..." -ForegroundColor Yellow
try {
    $mysqlVersion = mysql --version 2>$null
    if ($mysqlVersion) {
        Write-Host "  ✓ MySQL encontrado: $($mysqlVersion.Split("`n")[0])" -ForegroundColor Green
        $requisitos["MySQL 8.0+"] = $true
    }
} catch {
    Write-Host "  ✗ MySQL não encontrado" -ForegroundColor Red
}

Write-Host ""

# Verificar Docker
Write-Host "Verificando Docker..." -ForegroundColor Yellow
try {
    $dockerVersion = docker --version 2>$null
    if ($dockerVersion) {
        Write-Host "  ✓ Docker encontrado: $($dockerVersion.Split("`n")[0])" -ForegroundColor Green
        $requisitos["Docker"] = $true
    }
} catch {
    Write-Host "  ✗ Docker não encontrado" -ForegroundColor Red
}

Write-Host ""

# Verificar Docker Compose
Write-Host "Verificando Docker Compose..." -ForegroundColor Yellow
try {
    $dockerComposeVersion = docker-compose --version 2>$null
    if ($dockerComposeVersion) {
        Write-Host "  ✓ Docker Compose encontrado: $($dockerComposeVersion.Split("`n")[0])" -ForegroundColor Green
        $requisitos["Docker Compose"] = $true
    }
} catch {
    Write-Host "  ✗ Docker Compose não encontrado" -ForegroundColor Red
}

Write-Host ""
Write-Host "========================================" -ForegroundColor Cyan
Write-Host "  Resumo" -ForegroundColor Cyan
Write-Host "========================================" -ForegroundColor Cyan
Write-Host ""

$instalados = 0
$total = $requisitos.Count

foreach ($req in $requisitos.GetEnumerator()) {
    if ($req.Value) {
        Write-Host "  ✓ $($req.Key)" -ForegroundColor Green
        $instalados++
    } else {
        Write-Host "  ✗ $($req.Key)" -ForegroundColor Red
    }
}

Write-Host ""
Write-Host "Progresso: $instalados/$total requisitos instalados" -ForegroundColor $(if ($instalados -eq $total) { "Green" } else { "Yellow" })
Write-Host ""

# Recomendação
if ($requisitos["Docker"] -and $requisitos["Docker Compose"]) {
    Write-Host "✓ Docker está disponível! Recomendamos usar Docker para facilitar a instalação." -ForegroundColor Green
    Write-Host ""
    Write-Host "Próximos passos:" -ForegroundColor Cyan
    Write-Host "  1. docker-compose up -d --build" -ForegroundColor White
    Write-Host "  2. docker-compose exec app composer install" -ForegroundColor White
    Write-Host "  3. docker-compose exec app npm install" -ForegroundColor White
    Write-Host "  4. docker-compose exec app npm run build" -ForegroundColor White
    Write-Host "  5. docker-compose exec app php artisan key:generate" -ForegroundColor White
    Write-Host "  6. docker-compose exec app php artisan migrate" -ForegroundColor White
} elseif ($requisitos["PHP 8.2+"] -and $requisitos["Composer"] -and $requisitos["Node.js 18+"] -and $requisitos["NPM"] -and $requisitos["MySQL 8.0+"]) {
    Write-Host "✓ Todos os requisitos básicos estão instalados!" -ForegroundColor Green
    Write-Host ""
    Write-Host "Próximos passos:" -ForegroundColor Cyan
    Write-Host "  1. composer install" -ForegroundColor White
    Write-Host "  2. npm install" -ForegroundColor White
    Write-Host "  3. Copiar .env.example para .env e configurar" -ForegroundColor White
    Write-Host "  4. php artisan key:generate" -ForegroundColor White
    Write-Host "  5. php artisan migrate" -ForegroundColor White
    Write-Host "  6. npm run build" -ForegroundColor White
    Write-Host "  7. php artisan serve" -ForegroundColor White
} else {
    Write-Host "⚠ Alguns requisitos estão faltando. Consulte o arquivo REQUISITOS_INSTALACAO.md para mais detalhes." -ForegroundColor Yellow
}

Write-Host ""

