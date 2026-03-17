# Requisitos para Instalação - Sistema de Chamados

## 📋 Análise do Projeto

Este é um projeto **Laravel 11** (PHP) com frontend usando **Vite**, **TailwindCSS** e **Alpine.js**.

## 🛠️ Dependências Necessárias

### Opção 1: Usando Docker (RECOMENDADO)

O projeto já está configurado com Docker Compose. Você precisa instalar:

#### 1. Docker Desktop para Windows
- **Download**: https://www.docker.com/products/docker-desktop/
- **Versão mínima**: Qualquer versão recente que suporte Docker Compose v3.8+

#### 2. Verificar instalação:
```powershell
docker --version
docker-compose --version
```

### Opção 2: Instalação Manual (sem Docker)

Se preferir instalar diretamente na VM, você precisará:

#### 1. PHP 8.2 ou superior
- **Extensões necessárias**:
  - pdo_mysql
  - mbstring
  - exif
  - pcntl
  - bcmath
  - gd
  - zip
  - curl
  - xml
  - openssl

#### 2. Composer
- **Download**: https://getcomposer.org/download/
- Necessário para gerenciar dependências PHP

#### 3. Node.js 18.x ou superior
- **Download**: https://nodejs.org/
- Necessário para compilar assets do frontend

#### 4. NPM (vem com Node.js)
- Usado para instalar dependências JavaScript

#### 5. MySQL 8.0 ou superior
- Banco de dados do sistema
- Configuração padrão do docker-compose.yml:
  - Database: `sistema_chamados`
  - User: `sistema_chamados`
  - Password: `root`
  - Root Password: `root`

#### 6. Nginx ou Apache
- Servidor web (se não usar Docker)
- Nginx é recomendado conforme configuração do projeto

## 📦 Dependências do Projeto

### PHP (via Composer)
- Laravel Framework ^11.0
- Laravel Sanctum ^4.0
- Laravel Tinker ^2.8

### JavaScript (via NPM)
- vite ^5.0.10
- tailwindcss ^3.3.6
- alpinejs ^3.13.3
- chart.js ^4.5.1
- axios ^1.6.4
- laravel-vite-plugin ^1.0.4

## 🚀 Passos para Instalação

### Com Docker (Mais Fácil):

1. **Instalar Docker Desktop**
2. **Navegar até o diretório do projeto**
3. **Copiar arquivo .env** (se existir .env.example):
   ```powershell
   Copy-Item .env.example .env
   ```
4. **Subir os containers**:
   ```powershell
   docker-compose up -d --build
   ```
5. **Instalar dependências PHP**:
   ```powershell
   docker-compose exec app composer install
   ```
6. **Instalar dependências Node**:
   ```powershell
   docker-compose exec app npm install
   ```
7. **Compilar assets**:
   ```powershell
   docker-compose exec app npm run build
   ```
8. **Gerar chave da aplicação**:
   ```powershell
   docker-compose exec app php artisan key:generate
   ```
9. **Rodar migrations**:
   ```powershell
   docker-compose exec app php artisan migrate
   ```
10. **Acessar o sistema**:
    - Site: http://localhost:8080
    - phpMyAdmin: http://localhost:8081

### Sem Docker:

1. **Instalar PHP 8.2+ com extensões necessárias**
2. **Instalar Composer**
3. **Instalar Node.js 18+**
4. **Instalar MySQL 8.0**
5. **Configurar banco de dados** no arquivo `.env`
6. **Instalar dependências**:
   ```powershell
   composer install
   npm install
   ```
7. **Configurar .env** com credenciais do banco
8. **Gerar chave**:
   ```powershell
   php artisan key:generate
   ```
9. **Rodar migrations**:
   ```powershell
   php artisan migrate
   ```
10. **Compilar assets**:
    ```powershell
    npm run build
    ```
11. **Iniciar servidor de desenvolvimento**:
    ```powershell
    php artisan serve
    ```
    E em outro terminal:
    ```powershell
    npm run dev
    ```

## ⚠️ Observações Importantes

1. **Portas utilizadas** (se usar Docker):
   - 8080: Aplicação web
   - 8081: phpMyAdmin
   - 3306: MySQL

2. **Arquivo .env**: Certifique-se de ter um arquivo `.env` configurado com as credenciais corretas do banco de dados.

3. **Permissões**: O diretório `storage` precisa ter permissões de escrita.

4. **Extensões PHP**: Todas as extensões listadas acima são necessárias para o Laravel funcionar corretamente.

## 🔍 Verificação Rápida

Execute estes comandos para verificar o que já está instalado:

```powershell
php --version
composer --version
node --version
npm --version
docker --version
docker-compose --version
mysql --version
```

