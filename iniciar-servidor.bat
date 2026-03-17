@echo off
REM Script para iniciar o servidor Laravel e abrir no navegador
REM Windows Server 2019

echo ========================================
echo   Iniciando Servidor Laravel
echo   Sistema de Chamados
echo ========================================
echo.

REM Verificar se .env existe
if not exist .env (
    echo Arquivo .env nao encontrado. Criando a partir do env.example...
    copy env.example .env
    if %errorLevel% neq 0 (
        echo ERRO: Nao foi possivel criar o arquivo .env
        pause
        exit /b 1
    )
    echo Arquivo .env criado com sucesso!
    echo.
)

REM Verificar se APP_KEY está configurado
findstr /C:"APP_KEY=" .env | findstr /V "APP_KEY=$" >nul
if %errorLevel% neq 0 (
    echo Gerando chave da aplicacao...
    php artisan key:generate
    if %errorLevel% neq 0 (
        echo AVISO: Nao foi possivel gerar a chave. Verifique se o PHP esta instalado.
    )
    echo.
)

REM Verificar se vendor existe
if not exist vendor (
    echo Instalando dependencias PHP...
    composer install
    if %errorLevel% neq 0 (
        echo ERRO: Nao foi possivel instalar dependencias PHP
        pause
        exit /b 1
    )
    echo.
)

REM Verificar se node_modules existe
if not exist node_modules (
    echo Instalando dependencias Node.js...
    call npm install
    if %errorLevel% neq 0 (
        echo ERRO: Nao foi possivel instalar dependencias Node.js
        pause
        exit /b 1
    )
    echo.
)

REM Compilar assets (se necessário)
echo Compilando assets...
call npm run build
if %errorLevel% neq 0 (
    echo AVISO: Nao foi possivel compilar assets. Continuando mesmo assim...
)
echo.

REM Verificar se o banco de dados está configurado
echo Verificando conexao com banco de dados...
php artisan migrate:status >nul 2>&1
if %errorLevel% neq 0 (
    echo AVISO: Problema ao conectar com o banco de dados.
    echo Certifique-se de que o MySQL esta rodando e o .env esta configurado corretamente.
    echo.
    echo Deseja tentar rodar as migrations mesmo assim? (S/N)
    set /p resposta=
    if /i "%resposta%"=="S" (
        php artisan migrate --force
    )
) else (
    echo Banco de dados conectado com sucesso!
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

REM Iniciar servidor em background e abrir navegador
echo ========================================
echo   Iniciando servidor...
echo   O servidor estara disponivel em:
echo   http://localhost:8000
echo ========================================
echo.
echo Pressione Ctrl+C para parar o servidor
echo.

REM Abrir navegador após 3 segundos
start "" cmd /c "timeout /t 3 /nobreak >nul && start http://localhost:8000"

REM Iniciar servidor Laravel
php artisan serve

