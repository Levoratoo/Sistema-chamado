# Script de Instalação Automatizada - Sistema de Chamados
# Windows Server 2019
# Execute como Administrador: .\instalar-dependencias.ps1

# Verificar se está executando como Administrador
$isAdmin = ([Security.Principal.WindowsPrincipal] [Security.Principal.WindowsIdentity]::GetCurrent()).IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)
if (-not $isAdmin) {
    Write-Host "ERRO: Este script precisa ser executado como Administrador!" -ForegroundColor Red
    Write-Host "Execute: Start-Process powershell -Verb RunAs" -ForegroundColor Yellow
    exit 1
}

Write-Host "========================================" -ForegroundColor Cyan
Write-Host "  Instalação de Dependências" -ForegroundColor Cyan
Write-Host "  Sistema de Chamados - Windows Server 2019" -ForegroundColor Cyan
Write-Host "========================================" -ForegroundColor Cyan
Write-Host ""

# Função para verificar se um comando existe
function Test-Command {
    param($command)
    $null = Get-Command $command -ErrorAction SilentlyContinue
    return $?
}

# Função para adicionar ao PATH
function Add-ToPath {
    param($path)
    $currentPath = [Environment]::GetEnvironmentVariable("Path", "Machine")
    if ($currentPath -notlike "*$path*") {
        [Environment]::SetEnvironmentVariable("Path", "$currentPath;$path", "Machine")
        $env:Path += ";$path"
        Write-Host "  ✓ Adicionado ao PATH: $path" -ForegroundColor Green
    }
}

# 1. Verificar/Instalar Chocolatey
Write-Host "[1/8] Verificando Chocolatey..." -ForegroundColor Yellow
if (Test-Command "choco") {
    Write-Host "  ✓ Chocolatey já está instalado" -ForegroundColor Green
    choco upgrade chocolatey -y | Out-Null
} else {
    Write-Host "  Instalando Chocolatey..." -ForegroundColor Yellow
    Set-ExecutionPolicy Bypass -Scope Process -Force
    [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072
    iex ((New-Object System.Net.WebClient).DownloadString('https://community.chocolatey.org/install.ps1'))
    if (Test-Command "choco") {
        Write-Host "  ✓ Chocolatey instalado com sucesso" -ForegroundColor Green
    } else {
        Write-Host "  ✗ Erro ao instalar Chocolatey" -ForegroundColor Red
        exit 1
    }
}
Write-Host ""

# 2. Instalar PHP 8.2+
Write-Host "[2/8] Verificando PHP..." -ForegroundColor Yellow
if (Test-Command "php") {
    $phpVersion = php --version 2>$null
    $phpMajor = [int]($phpVersion -split ' ')[1].Split('.')[0]
    $phpMinor = [int]($phpVersion -split ' ')[1].Split('.')[1]
    if ($phpMajor -ge 8 -and $phpMinor -ge 2) {
        Write-Host "  ✓ PHP $phpMajor.$phpMinor já está instalado" -ForegroundColor Green
    } else {
        Write-Host "  Atualizando PHP para versão 8.2+..." -ForegroundColor Yellow
        choco install php -y --version=8.2.0
    }
} else {
    Write-Host "  Instalando PHP 8.2..." -ForegroundColor Yellow
    choco install php -y --version=8.2.0
    if (Test-Command "php") {
        Write-Host "  ✓ PHP instalado com sucesso" -ForegroundColor Green
        # Adicionar PHP ao PATH
        $phpPath = (Get-Command php).Source | Split-Path -Parent
        Add-ToPath $phpPath
    } else {
        Write-Host "  ✗ Erro ao instalar PHP" -ForegroundColor Red
    }
}

# Verificar extensões PHP
Write-Host "  Verificando extensões PHP..." -ForegroundColor Yellow
$phpIniPath = (php --ini | Select-String "Loaded Configuration File").ToString().Split("'")[1]
if ($phpIniPath) {
    $phpIniContent = Get-Content $phpIniPath -Raw
    $extensoes = @("extension=pdo_mysql", "extension=mbstring", "extension=gd", "extension=zip", "extension=curl", "extension=openssl")
    foreach ($ext in $extensoes) {
        if ($phpIniContent -notlike "*$ext*") {
            Add-Content -Path $phpIniPath -Value $ext
            Write-Host "    ✓ Habilitada extensão: $($ext.Split('=')[1])" -ForegroundColor Green
        }
    }
}
Write-Host ""

# 3. Instalar Composer
Write-Host "[3/8] Verificando Composer..." -ForegroundColor Yellow
if (Test-Command "composer") {
    Write-Host "  ✓ Composer já está instalado" -ForegroundColor Green
} else {
    Write-Host "  Instalando Composer..." -ForegroundColor Yellow
    choco install composer -y
    if (Test-Command "composer") {
        Write-Host "  ✓ Composer instalado com sucesso" -ForegroundColor Green
    } else {
        Write-Host "  ✗ Erro ao instalar Composer" -ForegroundColor Red
    }
}
Write-Host ""

# 4. Instalar Node.js 18+
Write-Host "[4/8] Verificando Node.js..." -ForegroundColor Yellow
if (Test-Command "node") {
    $nodeVersion = node --version
    $nodeMajor = [int]($nodeVersion -replace 'v', '').Split('.')[0]
    if ($nodeMajor -ge 18) {
        Write-Host "  ✓ Node.js $nodeVersion já está instalado" -ForegroundColor Green
    } else {
        Write-Host "  Atualizando Node.js para versão 18+..." -ForegroundColor Yellow
        choco install nodejs-lts -y
    }
} else {
    Write-Host "  Instalando Node.js LTS..." -ForegroundColor Yellow
    choco install nodejs-lts -y
    if (Test-Command "node") {
        Write-Host "  ✓ Node.js instalado com sucesso" -ForegroundColor Green
        # Atualizar PATH para incluir npm
        $nodePath = (Get-Command node).Source | Split-Path -Parent
        Add-ToPath $nodePath
        $npmPath = "$env:ProgramFiles\nodejs"
        Add-ToPath $npmPath
    } else {
        Write-Host "  ✗ Erro ao instalar Node.js" -ForegroundColor Red
    }
}

# Verificar NPM
if (Test-Command "npm") {
    $npmVersion = npm --version
    Write-Host "  ✓ NPM v$npmVersion instalado" -ForegroundColor Green
}
Write-Host ""

# 5. Instalar MySQL 8.0
Write-Host "[5/8] Verificando MySQL..." -ForegroundColor Yellow
if (Test-Command "mysql") {
    Write-Host "  ✓ MySQL já está instalado" -ForegroundColor Green
} else {
    Write-Host "  Instalando MySQL 8.0..." -ForegroundColor Yellow
    Write-Host "  NOTA: A instalação do MySQL pode requerer configuração manual." -ForegroundColor Yellow
    choco install mysql -y --version=8.0.35
    if (Test-Command "mysql") {
        Write-Host "  ✓ MySQL instalado com sucesso" -ForegroundColor Green
        Write-Host "  IMPORTANTE: Configure a senha root do MySQL!" -ForegroundColor Yellow
    } else {
        Write-Host "  ⚠ MySQL pode precisar de configuração manual" -ForegroundColor Yellow
    }
}
Write-Host ""

# 6. Instalar Docker (opcional, mas recomendado)
Write-Host "[6/8] Verificando Docker..." -ForegroundColor Yellow
if (Test-Command "docker") {
    Write-Host "  ✓ Docker já está instalado" -ForegroundColor Green
} else {
    Write-Host "  Tentando instalar Docker..." -ForegroundColor Yellow
    Write-Host "  NOTA: Docker no Windows Server requer configuração adicional." -ForegroundColor Yellow
    try {
        # Tentar instalar Docker via Chocolatey
        choco install docker-desktop -y
        Write-Host "  ⚠ Docker Desktop instalado. Pode ser necessário reiniciar o servidor." -ForegroundColor Yellow
    } catch {
        Write-Host "  ⚠ Docker não pôde ser instalado automaticamente." -ForegroundColor Yellow
        Write-Host "  Você pode instalar manualmente ou usar a instalação sem Docker." -ForegroundColor Yellow
    }
}

# Verificar Docker Compose
if (Test-Command "docker-compose") {
    Write-Host "  ✓ Docker Compose já está instalado" -ForegroundColor Green
} else {
    Write-Host "  Docker Compose não encontrado (normal se Docker não estiver instalado)" -ForegroundColor Yellow
}
Write-Host ""

# 7. Instalar Git (necessário para Composer)
Write-Host "[7/8] Verificando Git..." -ForegroundColor Yellow
if (Test-Command "git") {
    Write-Host "  ✓ Git já está instalado" -ForegroundColor Green
} else {
    Write-Host "  Instalando Git..." -ForegroundColor Yellow
    choco install git -y
    Write-Host "  ✓ Git instalado com sucesso" -ForegroundColor Green
}
Write-Host ""

# 8. Resumo final
Write-Host "[8/8] Resumo da Instalação" -ForegroundColor Yellow
Write-Host "========================================" -ForegroundColor Cyan
Write-Host ""

$instalados = @()

if (Test-Command "php") {
    $phpVer = (php --version 2>$null).Split("`n")[0]
    Write-Host "  ✓ PHP: $phpVer" -ForegroundColor Green
    $instalados += "PHP"
} else {
    Write-Host "  ✗ PHP: Não instalado" -ForegroundColor Red
}

if (Test-Command "composer") {
    $composerVer = (composer --version 2>$null).Split("`n")[0]
    Write-Host "  ✓ Composer: $composerVer" -ForegroundColor Green
    $instalados += "Composer"
} else {
    Write-Host "  ✗ Composer: Não instalado" -ForegroundColor Red
}

if (Test-Command "node") {
    $nodeVer = node --version
    Write-Host "  ✓ Node.js: $nodeVer" -ForegroundColor Green
    $instalados += "Node.js"
} else {
    Write-Host "  ✗ Node.js: Não instalado" -ForegroundColor Red
}

if (Test-Command "npm") {
    $npmVer = npm --version
    Write-Host "  ✓ NPM: v$npmVer" -ForegroundColor Green
    $instalados += "NPM"
} else {
    Write-Host "  ✗ NPM: Não instalado" -ForegroundColor Red
}

if (Test-Command "mysql") {
    Write-Host "  ✓ MySQL: Instalado" -ForegroundColor Green
    $instalados += "MySQL"
} else {
    Write-Host "  ⚠ MySQL: Pode precisar configuração manual" -ForegroundColor Yellow
}

if (Test-Command "docker") {
    Write-Host "  ✓ Docker: Instalado" -ForegroundColor Green
    $instalados += "Docker"
} else {
    Write-Host "  ⚠ Docker: Opcional (não instalado)" -ForegroundColor Yellow
}

if (Test-Command "git") {
    Write-Host "  ✓ Git: Instalado" -ForegroundColor Green
    $instalados += "Git"
} else {
    Write-Host "  ✗ Git: Não instalado" -ForegroundColor Red
}

Write-Host ""
Write-Host "========================================" -ForegroundColor Cyan
Write-Host "Instalação concluída!" -ForegroundColor Green
Write-Host ""
Write-Host "Próximos passos:" -ForegroundColor Cyan
Write-Host "1. Reinicie o PowerShell para atualizar o PATH" -ForegroundColor White
Write-Host "2. Navegue até o diretório do projeto" -ForegroundColor White
Write-Host "3. Execute: composer install" -ForegroundColor White
Write-Host "4. Execute: npm install" -ForegroundColor White
Write-Host "5. Configure o arquivo .env com as credenciais do banco" -ForegroundColor White
Write-Host "6. Execute: php artisan key:generate" -ForegroundColor White
Write-Host "7. Execute: php artisan migrate" -ForegroundColor White
Write-Host "8. Execute: npm run build" -ForegroundColor White
Write-Host ""

