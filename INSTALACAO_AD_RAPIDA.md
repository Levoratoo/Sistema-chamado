# 🚀 Instalação Rápida - Integração Active Directory

## ⚡ Passos Rápidos

### 1. Instalar Extensão PHP LDAP

**Windows:**
1. Abra `php.ini`
2. Descomente: `extension=ldap`
3. Reinicie PHP/servidor

**Verificar:**
```bash
php -m | findstr ldap
```

### 2. Executar Migration

```bash
php artisan migrate
```

### 3. Configurar .env

Adicione ao `.env`:

```env
LDAP_SERVER_1=192.168.1.41
LDAP_SERVER_2=192.168.1.50
LDAP_PORT=389
LDAP_BASE_DN=DC=prtbg,DC=local
LDAP_SYNC_ON_LOGIN=true
```

### 4. Testar Conexão

```bash
php artisan ad:sync-users
```

### 5. Testar Login

Faça login com um usuário do AD usando o `sAMAccountName` (ex: `joao.silva`)

## ✅ Pronto!

O sistema agora:
- ✅ Autentica usuários do AD automaticamente
- ✅ Sincroniza dados no primeiro login
- ✅ Atualiza roles baseado em grupos AD
- ✅ Mantém usuários locais funcionando

## 📚 Documentação Completa

Veja `docs/INTEGRACAO_AD.md` para detalhes completos.






