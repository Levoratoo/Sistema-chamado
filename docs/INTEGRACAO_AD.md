# 🔐 Guia de Integração com Active Directory

## 📋 Pré-requisitos

### 1. Instalar Extensão PHP LDAP

**No Windows:**

1. Abra o arquivo `php.ini` (geralmente em `C:\php\php.ini` ou onde o PHP está instalado)
2. Procure pela linha: `;extension=ldap`
3. Remova o `;` para descomentar: `extension=ldap`
4. Salve o arquivo
5. Reinicie o servidor web/PHP

**Verificar se está instalado:**
```bash
php -m | findstr ldap
```

Se aparecer `ldap`, está instalado corretamente.

### 2. Configurar Firewall

Certifique-se de que o servidor Laravel pode acessar os Domain Controllers:
- **Porta 389 (LDAP)**: IPs `192.168.1.41` e `192.168.1.50`
- **Porta 636 (LDAPS)**: Se usar SSL

## ⚙️ Configuração

### 1. Configurar Variáveis de Ambiente

Edite o arquivo `.env` e adicione:

```env
# Active Directory Configuration
LDAP_SERVER_1=192.168.1.41
LDAP_SERVER_2=192.168.1.50
LDAP_PORT=389
LDAP_SSL_PORT=636
LDAP_BASE_DN=DC=prtbg,DC=local
LDAP_USERNAME=
LDAP_PASSWORD=
LDAP_USE_SSL=false
LDAP_USE_TLS=false
LDAP_TIMEOUT=5
LDAP_SYNC_ON_LOGIN=true
LDAP_UPDATE_EXISTING=true
LDAP_CREATE_ON_LOGIN=true
```

**Nota sobre credenciais de serviço:**
- `LDAP_USERNAME` e `LDAP_PASSWORD` são opcionais
- Se não informados, será usado bind anônimo (pode não funcionar dependendo da configuração do AD)
- Para melhor segurança, crie um usuário de serviço no AD com permissões de leitura

### 2. Executar Migration

```bash
php artisan migrate
```

Isso adicionará os campos necessários à tabela `users`:
- `ad_guid`: GUID único do usuário no AD
- `ad_dn`: Distinguished Name do usuário
- `ad_sync_at`: Data da última sincronização
- `is_ad_user`: Flag indicando se é usuário do AD

### 3. Configurar Mapeamento de Grupos

Edite `config/ldap.php` e ajuste o mapeamento de grupos AD para roles:

```php
'group_role_map' => [
    'Domain Admins' => 'admin',
    'Administradores' => 'admin',
    'Gestores' => 'gestor',
    'Atendentes' => 'atendente',
    'Usuarios' => 'usuario',
],
```

## 🔄 Sincronização de Usuários

### Sincronização Manual

Para sincronizar todos os usuários do AD:

```bash
php artisan ad:sync-users
```

**Opções:**
- `--dry-run`: Apenas simular, não salvar no banco
- `--force`: Forçar sincronização mesmo se já sincronizado recentemente

### Sincronização Automática

A sincronização automática acontece em dois momentos:

1. **No Login**: Quando um usuário faz login, o sistema:
   - Autentica no AD
   - Busca dados atualizados do usuário
   - Sincroniza/cria o usuário no banco
   - Faz login

2. **Agendada (Opcional)**: Você pode criar um agendamento no `app/Console/Kernel.php`:

```php
protected function schedule(Schedule $schedule)
{
    $schedule->command('ad:sync-users')
        ->daily()
        ->at('02:00');
}
```

## 🔐 Autenticação

### Fluxo de Login

1. **Tentativa AD**: Sistema tenta autenticar no Active Directory
2. **Sincronização**: Se autenticação AD bem-sucedida, sincroniza/cria usuário
3. **Login**: Faz login do usuário no sistema
4. **Fallback**: Se AD falhar, tenta autenticação local (usuários sem AD)

### Formatos de Login Aceitos

- `sAMAccountName`: Ex: `joao.silva`
- `userPrincipalName`: Ex: `joao.silva@prtbg.local`

## 📊 Mapeamento de Dados

### Campos Sincronizados do AD

| Campo AD | Campo Sistema | Observação |
|----------|--------------|------------|
| `sAMAccountName` | `login` | Usado para login |
| `mail` ou `userPrincipalName` | `email` | Email do usuário |
| `displayName` | `name` | Nome completo |
| `objectGUID` | `ad_guid` | Identificador único |
| `distinguishedName` | `ad_dn` | DN completo |
| `memberOf` | `role_id` | Mapeado via `group_role_map` |

### Mapeamento de Roles

O sistema verifica os grupos do AD em ordem e atribui a primeira role encontrada no mapeamento. Se nenhum grupo corresponder, usa a role padrão `usuario`.

## 🛠️ Troubleshooting

### Erro: "Extensão LDAP não está instalada"

**Solução:**
1. Instale a extensão PHP LDAP (veja pré-requisitos)
2. Reinicie o servidor web/PHP
3. Verifique com: `php -m | findstr ldap`

### Erro: "Não foi possível conectar a nenhum servidor AD"

**Possíveis causas:**
1. Firewall bloqueando portas 389/636
2. Servidores AD inacessíveis da rede
3. IPs incorretos no `.env`
4. Timeout muito baixo (aumente `LDAP_TIMEOUT`)

**Solução:**
1. Teste conectividade: `ping 192.168.1.41`
2. Teste porta: `telnet 192.168.1.41 389`
3. Verifique IPs no `.env`
4. Aumente `LDAP_TIMEOUT` para 10 ou mais

### Erro: "Credenciais inválidas" mesmo com usuário AD válido

**Possíveis causas:**
1. Formato de DN incorreto
2. Senha expirada no AD
3. Conta desabilitada no AD

**Solução:**
1. Verifique se o usuário pode fazer login no Windows
2. Verifique logs em `storage/logs/laravel.log`
3. Teste com outro usuário AD

### Usuários não aparecem na sincronização

**Possíveis causas:**
1. Filtro de busca muito restritivo
2. Base DN incorreta
3. Usuários em OUs diferentes

**Solução:**
1. Verifique `LDAP_BASE_DN` no `.env`
2. Ajuste `LDAP_USER_FILTER` se necessário
3. Verifique se usuários estão na OU correta

## 📝 Logs

Os logs de sincronização e autenticação AD são salvos em:
- `storage/logs/laravel.log`

Procure por:
- `"Conectado ao AD"`
- `"Usuário sincronizado"`
- `"Login AD bem-sucedido"`
- `"Erro ao conectar ao AD"`

## 🔒 Segurança

### Recomendações

1. **Usuário de Serviço**: Crie um usuário AD específico para o sistema com permissões mínimas (apenas leitura)
2. **SSL/TLS**: Se possível, use `LDAP_USE_SSL=true` ou `LDAP_USE_TLS=true`
3. **Senhas**: Nunca commite o `.env` com senhas
4. **Firewall**: Restrinja acesso às portas LDAP apenas para o servidor Laravel

### Usuários Locais vs AD

- **Usuários AD**: `is_ad_user = true`, `password = NULL`
- **Usuários Locais**: `is_ad_user = false`, `password` hashado

Usuários locais continuam funcionando normalmente para casos especiais.

## ✅ Checklist de Implementação

- [ ] Extensão PHP LDAP instalada
- [ ] Firewall configurado (portas 389/636)
- [ ] Variáveis AD configuradas no `.env`
- [ ] Migration executada (`php artisan migrate`)
- [ ] Mapeamento de grupos configurado em `config/ldap.php`
- [ ] Teste de conexão: `php artisan ad:sync-users`
- [ ] Teste de login com usuário AD
- [ ] Verificação de logs

## 📞 Suporte

Em caso de problemas:
1. Verifique os logs em `storage/logs/laravel.log`
2. Execute `php artisan ad:sync-users` para testar conexão
3. Verifique conectividade de rede com os DCs
4. Consulte a documentação do Active Directory da empresa

---

**Última atualização**: 12/11/2025  
**Versão**: 1.0.0






