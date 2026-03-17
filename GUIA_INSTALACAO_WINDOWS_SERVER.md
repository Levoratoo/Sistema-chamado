# Guia de Instalação - Windows Server 2019

## 🚀 Instalação Rápida (Recomendado)

### Opção 1: Script Automatizado

1. **Abra o PowerShell ou CMD como Administrador**
   - Clique com botão direito no PowerShell/CMD
   - Selecione "Executar como administrador"

2. **Navegue até o diretório do projeto**:
   ```cmd
   cd "\\PRINT-1643\Sistemas de chamado"
   ```

3. **Execute o script de instalação**:
   ```cmd
   instalar-tudo.bat
   ```

   Ou se preferir PowerShell:
   ```powershell
   .\instalar-dependencias.ps1
   ```

### Opção 2: Instalação Manual via Chocolatey

Se o script não funcionar, instale manualmente:

#### 1. Instalar Chocolatey (se ainda não tiver)

Abra PowerShell como Administrador e execute:
```powershell
Set-ExecutionPolicy Bypass -Scope Process -Force
[System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072
iex ((New-Object System.Net.WebClient).DownloadString('https://community.chocolatey.org/install.ps1'))
```

#### 2. Instalar PHP 8.2
```cmd
choco install php -y --version=8.2.0
```

#### 3. Instalar Composer
```cmd
choco install composer -y
```

#### 4. Instalar Node.js 18 LTS
```cmd
choco install nodejs-lts -y
```

#### 5. Instalar MySQL 8.0
```cmd
choco install mysql -y --version=8.0.35
```

**IMPORTANTE**: Após instalar MySQL, você precisará:
- Configurar a senha root
- Criar o banco de dados `sistema_chamados`
- Criar o usuário `sistema_chamados` com senha `root`

#### 6. Instalar Git
```cmd
choco install git -y
```

#### 7. Instalar Docker (Opcional, mas recomendado)
```cmd
choco install docker-desktop -y
```

**NOTA**: Docker no Windows Server pode requerer configuração adicional e reinicialização.

## ⚙️ Configuração Pós-Instalação

### 1. Configurar PHP

Após instalar PHP, você precisa habilitar as extensões necessárias:

1. Encontre o arquivo `php.ini`:
   ```cmd
   php --ini
   ```

2. Edite o arquivo `php.ini` e descomente/adicione estas linhas:
   ```ini
   extension=pdo_mysql
   extension=mbstring
   extension=gd
   extension=zip
   extension=curl
   extension=openssl
   extension=exif
   extension=pcntl
   extension=bcmath
   ```

### 2. Configurar MySQL

1. Inicie o serviço MySQL:
   ```cmd
   net start MySQL80
   ```

2. Configure a senha root:
   ```cmd
   mysql -u root -p
   ```
   (Na primeira vez, pode não pedir senha)

3. Crie o banco de dados e usuário:
   ```sql
   CREATE DATABASE sistema_chamados CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'sistema_chamados'@'localhost' IDENTIFIED BY 'root';
   GRANT ALL PRIVILEGES ON sistema_chamados.* TO 'sistema_chamados'@'localhost';
   FLUSH PRIVILEGES;
   EXIT;
   ```

### 3. Configurar Variáveis de Ambiente

Após instalar tudo, **REINICIE o PowerShell/CMD** para que as variáveis de ambiente sejam atualizadas.

Ou atualize manualmente o PATH:
1. Abra "Variáveis de Ambiente" (System Properties > Environment Variables)
2. Adicione ao PATH do Sistema:
   - `C:\tools\php`
   - `C:\ProgramData\chocolatey\bin`
   - `C:\Program Files\nodejs`

## 📦 Instalar Dependências do Projeto

Após instalar todas as ferramentas:

1. **Navegue até o diretório do projeto**:
   ```cmd
   cd "\\PRINT-1643\Sistemas de chamado"
   ```

2. **Instalar dependências PHP**:
   ```cmd
   composer install
   ```

3. **Instalar dependências Node.js**:
   ```cmd
   npm install
   ```

4. **Configurar arquivo .env**:
   - Copie `.env.example` para `.env` (se existir)
   - Ou crie um arquivo `.env` com:
   ```env
   APP_NAME="Sistema de Chamados"
   APP_ENV=local
   APP_KEY=
   APP_DEBUG=true
   APP_URL=http://localhost

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=sistema_chamados
   DB_USERNAME=sistema_chamados
   DB_PASSWORD=root
   ```

5. **Gerar chave da aplicação**:
   ```cmd
   php artisan key:generate
   ```

6. **Rodar migrations**:
   ```cmd
   php artisan migrate
   ```

7. **Compilar assets**:
   ```cmd
   npm run build
   ```

8. **Iniciar servidor de desenvolvimento**:
   ```cmd
   php artisan serve
   ```

   O site estará disponível em: `http://localhost:8000`

## 🔍 Verificação

Execute o script de verificação para confirmar que tudo está instalado:
```cmd
.\verificar-instalacao.ps1
```

Ou verifique manualmente:
```cmd
php --version
composer --version
node --version
npm --version
mysql --version
```

## ⚠️ Problemas Comuns

### Chocolatey não instala
- Certifique-se de estar executando como Administrador
- Execute: `Set-ExecutionPolicy RemoteSigned -Scope CurrentUser`

### PHP não encontrado após instalação
- Reinicie o PowerShell/CMD
- Verifique se o PHP foi adicionado ao PATH

### MySQL não inicia
- Verifique se o serviço está rodando: `net start MySQL80`
- Verifique os logs em: `C:\ProgramData\MySQL\MySQL Server 8.0\Data\`

### Docker não funciona
- Docker Desktop pode não funcionar bem no Windows Server sem interface gráfica
- Considere usar Docker Engine ou instalação sem Docker

## 📝 Notas Importantes

- **Windows Server 2019** pode ter algumas limitações com Docker Desktop
- Se Docker não funcionar, você pode rodar tudo diretamente na VM
- Certifique-se de que as portas 3306 (MySQL) e 8000 (Laravel) estão abertas no firewall
- Para produção, considere usar IIS ou Nginx como servidor web

