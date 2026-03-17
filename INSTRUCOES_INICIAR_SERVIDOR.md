# 🚀 Como Iniciar o Servidor

## Método Rápido (Recomendado)

1. **Abra o CMD ou PowerShell** no diretório do projeto:
   ```cmd
   cd "\\PRINT-1643\Sistemas de chamado"
   ```

2. **Execute o script**:
   ```cmd
   subir-servidor.bat
   ```

   Ou se preferir PowerShell:
   ```powershell
   .\iniciar-servidor.ps1
   ```

O script irá:
- ✅ Criar o arquivo `.env` se não existir
- ✅ Gerar a chave da aplicação
- ✅ Limpar o cache
- ✅ Abrir o navegador automaticamente em `http://localhost:8000`
- ✅ Iniciar o servidor Laravel

## Método Manual

Se preferir executar os comandos manualmente:

```cmd
REM 1. Criar .env (se não existir)
copy env.example .env

REM 2. Gerar chave da aplicação
php artisan key:generate

REM 3. Limpar cache
php artisan config:clear
php artisan cache:clear

REM 4. Abrir navegador (em outro terminal ou depois)
start http://localhost:8000

REM 5. Iniciar servidor
php artisan serve
```

## ⚠️ Antes de Iniciar

Certifique-se de que:

1. **PHP está instalado e no PATH**
   ```cmd
   php --version
   ```

2. **Composer está instalado**
   ```cmd
   composer --version
   ```

3. **Dependências estão instaladas**:
   ```cmd
   composer install
   npm install
   npm run build
   ```

4. **MySQL está rodando** (se usar banco de dados)
   ```cmd
   net start MySQL80
   ```

5. **Arquivo .env está configurado** com as credenciais do banco:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=sistema_chamados
   DB_USERNAME=sistema_chamados
   DB_PASSWORD=root
   ```

## 🌐 Acessar o Site

Após iniciar o servidor, o site estará disponível em:
- **Local**: http://localhost:8000
- **Rede**: http://[IP-DA-VM]:8000

## 🛑 Parar o Servidor

Pressione `Ctrl+C` no terminal onde o servidor está rodando.

## 🔧 Problemas Comuns

### Porta 8000 já está em uso
```cmd
php artisan serve --port=8001
```

### Erro de conexão com banco
- Verifique se o MySQL está rodando: `net start MySQL80`
- Verifique as credenciais no arquivo `.env`
- Teste a conexão: `php artisan migrate:status`

### Erro "APP_KEY not set"
```cmd
php artisan key:generate
```

### Assets não carregam
```cmd
npm run build
```

