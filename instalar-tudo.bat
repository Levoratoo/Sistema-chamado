@echo off
REM Script de Instalação Automatizada - Sistema de Chamados
REM Windows Server 2019
REM Execute como Administrador

echo ========================================
echo   Instalacao de Dependencias
echo   Sistema de Chamados - Windows Server 2019
echo ========================================
echo.

REM Verificar se está executando como Administrador
net session >nul 2>&1
if %errorLevel% neq 0 (
    echo ERRO: Este script precisa ser executado como Administrador!
    echo Clique com botao direito e selecione "Executar como administrador"
    pause
    exit /b 1
)

echo [1/7] Verificando Chocolatey...
where choco >nul 2>&1
if %errorLevel% equ 0 (
    echo   Chocolatey ja esta instalado
    choco upgrade chocolatey -y
) else (
    echo   Instalando Chocolatey...
    powershell -NoProfile -ExecutionPolicy Bypass -Command "Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://community.chocolatey.org/install.ps1'))"
    if %errorLevel% neq 0 (
        echo   ERRO ao instalar Chocolatey
        pause
        exit /b 1
    )
    echo   Chocolatey instalado com sucesso
)
echo.

echo [2/7] Instalando PHP 8.2...
where php >nul 2>&1
if %errorLevel% equ 0 (
    echo   PHP ja esta instalado
) else (
    choco install php -y --version=8.2.0
    if %errorLevel% equ 0 (
        echo   PHP instalado com sucesso
    ) else (
        echo   ERRO ao instalar PHP
    )
)
echo.

echo [3/7] Instalando Composer...
where composer >nul 2>&1
if %errorLevel% equ 0 (
    echo   Composer ja esta instalado
) else (
    choco install composer -y
    if %errorLevel% equ 0 (
        echo   Composer instalado com sucesso
    ) else (
        echo   ERRO ao instalar Composer
    )
)
echo.

echo [4/7] Instalando Node.js LTS...
where node >nul 2>&1
if %errorLevel% equ 0 (
    echo   Node.js ja esta instalado
) else (
    choco install nodejs-lts -y
    if %errorLevel% equ 0 (
        echo   Node.js instalado com sucesso
    ) else (
        echo   ERRO ao instalar Node.js
    )
)
echo.

echo [5/7] Instalando MySQL 8.0...
where mysql >nul 2>&1
if %errorLevel% equ 0 (
    echo   MySQL ja esta instalado
) else (
    echo   Instalando MySQL 8.0...
    echo   NOTA: A instalacao do MySQL pode requerer configuracao manual.
    choco install mysql -y --version=8.0.35
    if %errorLevel% equ 0 (
        echo   MySQL instalado com sucesso
        echo   IMPORTANTE: Configure a senha root do MySQL!
    ) else (
        echo   AVISO: MySQL pode precisar de configuracao manual
    )
)
echo.

echo [6/7] Instalando Git...
where git >nul 2>&1
if %errorLevel% equ 0 (
    echo   Git ja esta instalado
) else (
    choco install git -y
    if %errorLevel% equ 0 (
        echo   Git instalado com sucesso
    ) else (
        echo   ERRO ao instalar Git
    )
)
echo.

echo [7/7] Instalando Docker (opcional)...
where docker >nul 2>&1
if %errorLevel% equ 0 (
    echo   Docker ja esta instalado
) else (
    echo   Tentando instalar Docker Desktop...
    echo   NOTA: Docker no Windows Server requer configuracao adicional.
    choco install docker-desktop -y
    if %errorLevel% equ 0 (
        echo   Docker Desktop instalado. Pode ser necessario reiniciar o servidor.
    ) else (
        echo   AVISO: Docker nao pode ser instalado automaticamente.
        echo   Voce pode instalar manualmente ou usar a instalacao sem Docker.
    )
)
echo.

echo ========================================
echo Instalacao concluida!
echo.
echo IMPORTANTE: Reinicie o PowerShell/CMD para atualizar o PATH
echo.
echo Proximos passos:
echo 1. Navegue ate o diretorio do projeto
echo 2. Execute: composer install
echo 3. Execute: npm install
echo 4. Configure o arquivo .env com as credenciais do banco
echo 5. Execute: php artisan key:generate
echo 6. Execute: php artisan migrate
echo 7. Execute: npm run build
echo ========================================
pause

