@echo off
REM Script simples para subir o servidor e abrir navegador
REM Execute: .\subir-servidor.bat

echo ========================================
echo   Iniciando Servidor Laravel
echo   Sistema de Chamados
echo ========================================
echo.

REM Verificar se PHP está instalado
where php >nul 2>&1
if %errorLevel% neq 0 (
    echo ERRO: PHP nao encontrado!
    echo.
    echo Instale o PHP usando:
    echo   choco install php -y
    echo.
    echo Ou reinicie o CMD/PowerShell apos instalar o PHP
    pause
    exit /b 1
)

echo PHP encontrado!
php --version | findstr /C:"PHP"
echo.

REM Criar .env se não existir
if not exist .env (
    echo Criando arquivo .env...
    if exist env.example (
        copy env.example .env
        echo Arquivo .env criado com sucesso!
    ) else (
        echo AVISO: Arquivo env.example nao encontrado
    )
    echo.
)

REM Gerar chave se necessário
echo Verificando chave da aplicacao...
php artisan key:generate --force >nul 2>&1
if %errorLevel% equ 0 (
    echo Chave configurada!
) else (
    echo AVISO: Nao foi possivel gerar a chave automaticamente
)
echo.

REM Limpar cache
echo Limpando cache...
php artisan config:clear >nul 2>&1
php artisan cache:clear >nul 2>&1
php artisan route:clear >nul 2>&1
php artisan view:clear >nul 2>&1
echo Cache limpo!
echo.

REM Verificar dependências
if not exist vendor (
    echo AVISO: Diretorio 'vendor' nao encontrado!
    echo Execute: composer install
    echo.
)

if not exist node_modules (
    echo AVISO: Diretorio 'node_modules' nao encontrado!
    echo Execute: npm install
    echo.
)

echo ========================================
echo   Servidor iniciando...
echo   URL: http://localhost:8000
echo ========================================
echo.
echo Pressione Ctrl+C para parar o servidor
echo.

REM Abrir navegador após 2 segundos
start "" cmd /c "timeout /t 2 /nobreak >nul && start http://localhost:8000"

REM Iniciar servidor
php artisan serve

