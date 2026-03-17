# 🔐 Configuração de Credenciais de Serviço para AD

## ⚠️ Situação Atual

A sincronização em massa de usuários requer **credenciais de serviço** no Active Directory, pois o bind anônimo não tem permissões suficientes para fazer buscas.

## ✅ Soluções Disponíveis

### Opção 1: Sincronização Automática no Login (JÁ FUNCIONANDO)

**Não precisa fazer nada!** O sistema já está configurado para:

1. Quando um usuário faz login, autentica no AD
2. Busca os dados do usuário no AD
3. Sincroniza/cria o usuário automaticamente no banco
4. Faz login

**Vantagens:**
- ✅ Funciona imediatamente
- ✅ Não precisa de credenciais de serviço
- ✅ Sincroniza apenas usuários que realmente usam o sistema

**Desvantagens:**
- ⚠️ Usuários só aparecem no sistema após primeiro login

### Opção 2: Criar Usuário de Serviço no AD (Para Sincronização em Massa)

Se você quiser sincronizar **todos** os usuários do AD de uma vez:

#### 1. Criar Usuário de Serviço no AD

No Active Directory, crie um usuário (ex: `svc_sistema_chamados`) com:
- **Permissões**: Apenas leitura de usuários e grupos
- **Localização**: Pode ser em qualquer OU (recomendado: OU de Service Accounts)

#### 2. Configurar no .env

```env
LDAP_USERNAME=svc_sistema_chamados
LDAP_PASSWORD=senha_do_usuario_servico
```

**OU** se o usuário estiver em uma OU específica:

```env
LDAP_USERNAME=CN=svc_sistema_chamados,OU=Service Accounts,DC=prtbg,DC=local
LDAP_PASSWORD=senha_do_usuario_servico
```

#### 3. Executar Sincronização

```bash
php artisan ad:sync-users
```

## 🔍 Testar Conexão

Para diagnosticar problemas de conexão:

```bash
php artisan ad:test-connection
```

Este comando testa:
- Conexão com os servidores AD
- Bind anônimo e com credenciais
- Diferentes Base DNs
- Lista alguns usuários encontrados

## 📝 Exemplo de Usuário de Serviço

**Nome**: `svc_sistema_chamados`  
**Senha**: (senha forte)  
**Permissões**: 
- Leitura de objetos User
- Leitura de atributos User
- Leitura de grupos (memberOf)

**DN Exemplo**: `CN=svc_sistema_chamados,OU=Service Accounts,DC=prtbg,DC=local`

## 🎯 Recomendação

Para começar rapidamente, use a **Opção 1** (sincronização no login). É mais segura e não requer configuração adicional.

Quando precisar sincronizar todos os usuários de uma vez, configure as credenciais de serviço e use a Opção 2.

---

**Última atualização**: 12/11/2025






