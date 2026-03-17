# 📋 Passo a Passo - Configuração de Sincronização AD para Infraestrutura

## 🎯 Objetivo

Configurar um usuário de serviço no Active Directory para permitir que o sistema de chamados sincronize automaticamente todos os usuários do AD.

---

## 📝 Pré-requisitos

- Acesso ao Active Directory (Domain Admin ou permissões equivalentes)
- Conhecimento básico de AD Users and Computers
- Informações do servidor AD:
  - **Servidor 1**: `192.168.1.41` (VMAD)
  - **Servidor 2**: `192.168.1.50` (VMADSEC)
  - **Domínio**: `prtbg.local`
  - **Base DN**: `DC=prtbg,DC=local`

---

## 🔧 Passo 1: Criar Usuário de Serviço no AD

### 1.1. Abrir AD Users and Computers

1. Abra o **Active Directory Users and Computers**
2. Conecte-se ao domínio `prtbg.local`

### 1.2. Criar OU para Service Accounts (Opcional, mas Recomendado)

1. Clique com botão direito no domínio `prtbg.local`
2. Selecione **New** → **Organizational Unit**
3. Nome: `Service Accounts`
4. Clique em **OK**

### 1.3. Criar o Usuário de Serviço

1. Clique com botão direito na OU **Service Accounts** (ou em **Users** se não criou a OU)
2. Selecione **New** → **User**
3. Preencha:
   - **First name**: `Sistema`
   - **Last name**: `Chamados`
   - **User logon name**: `svc_sistema_chamados`
   - **User logon name (pre-Windows 2000)**: `svc_sistema_chamados`
4. Clique em **Next**
5. Defina uma **senha forte** (anote esta senha, será necessária)
6. Marque:
   - ✅ **Password never expires**
   - ✅ **User cannot change password**
7. Clique em **Next** → **Finish**

### 1.4. Verificar o Distinguished Name (DN)

1. Clique com botão direito no usuário `svc_sistema_chamados`
2. Selecione **Properties**
3. Vá na aba **Attribute Editor**
4. Se não estiver visível, habilite: **View** → **Advanced Features**
5. Procure pelo atributo `distinguishedName`
6. Anote o valor (exemplo: `CN=svc_sistema_chamados,OU=Service Accounts,DC=prtbg,DC=local`)

---

## 🔐 Passo 2: Configurar Permissões do Usuário de Serviço

### 2.1. Permissões Necessárias

O usuário de serviço precisa de permissões de **leitura** em:
- Objetos User
- Atributos User (especialmente: sAMAccountName, displayName, mail, memberOf, objectGUID)
- Grupos (para ler memberOf)

### 2.2. Configurar Permissões via Delegation of Control (Método Recomendado)

1. No **AD Users and Computers**, habilite **View** → **Advanced Features**
2. Clique com botão direito no domínio `prtbg.local` (ou na OU onde estão os usuários)
3. Selecione **Delegate Control...**
4. Clique em **Next**
5. Clique em **Add...**
6. Digite `svc_sistema_chamados` e clique em **Check Names**
7. Selecione o usuário e clique em **OK**
8. Clique em **Next**
9. Selecione **Create a custom task to delegate**
10. Clique em **Next**
11. Selecione **Only the following objects in the folder**
12. Marque:
    - ✅ **User objects**
    - ✅ **Group objects**
13. Clique em **Next**
14. Em **Permissions**, marque:
    - ✅ **General** → **Read** (todas as sub-opções)
    - ✅ **Property-specific** → **Read** (todas as propriedades)
15. Clique em **Next** → **Finish**

### 2.3. Configurar Permissões via Security Tab (Método Alternativo)

1. Clique com botão direito no domínio `prtbg.local`
2. Selecione **Properties**
3. Vá na aba **Security**
4. Clique em **Advanced**
5. Clique em **Add**
6. Digite `svc_sistema_chamados` e clique em **Check Names**
7. Clique em **OK**
8. Em **Applies to**, selecione **Descendant User objects**
9. Em **Permissions**, marque:
    - ✅ **Read** (Allow)
    - ✅ **Read all properties** (Allow)
10. Clique em **OK** em todas as janelas

---

## 🧪 Passo 3: Testar Conexão LDAP

### 3.1. Testar do Servidor AD (PowerShell)

Execute no PowerShell como Administrador:

```powershell
# Testar conexão LDAP
$ldap = [ADSI]"LDAP://192.168.1.41:389/DC=prtbg,DC=local"
$ldap.Path

# Testar autenticação do usuário de serviço
$username = "svc_sistema_chamados@prtbg.local"
$password = "senha_do_usuario" | ConvertTo-SecureString -AsPlainText -Force
$credential = New-Object System.Management.Automation.PSCredential($username, $password)

# Tentar buscar usuários
$searcher = [adsisearcher]"(&(objectClass=user)(objectCategory=person))"
$searcher.SearchRoot = [adsi]"LDAP://DC=prtbg,DC=local"
$searcher.PageSize = 1000
$results = $searcher.FindAll()
Write-Host "Usuários encontrados: $($results.Count)"
```

### 3.2. Testar do Servidor da Aplicação

Se possível, teste a conexão do servidor onde a aplicação está rodando:

```powershell
# Testar conectividade
Test-NetConnection -ComputerName 192.168.1.41 -Port 389
Test-NetConnection -ComputerName 192.168.1.50 -Port 389
```

Ambos devem retornar `TcpTestSucceeded : True`

---

## ⚙️ Passo 4: Fornecer Informações para o Desenvolvedor

Envie as seguintes informações para o desenvolvedor:

### 4.1. Credenciais do Usuário de Serviço

```
Usuário: svc_sistema_chamados
Senha: [senha definida no Passo 1.3]
DN Completo: [valor anotado no Passo 1.4]
```

### 4.2. Formato para Configuração

O desenvolvedor precisará adicionar no arquivo `.env` da aplicação:

```env
LDAP_USERNAME=svc_sistema_chamados
LDAP_PASSWORD=senha_do_usuario
```

**OU** se o usuário estiver em uma OU específica:

```env
LDAP_USERNAME=CN=svc_sistema_chamados,OU=Service Accounts,DC=prtbg,DC=local
LDAP_PASSWORD=senha_do_usuario
```

### 4.3. Informações Adicionais (Já Configuradas)

```
LDAP_SERVER_1=192.168.1.41
LDAP_SERVER_2=192.168.1.50
LDAP_PORT=389
LDAP_BASE_DN=DC=prtbg,DC=local
```

---

## ✅ Passo 5: Validação Final

Após o desenvolvedor configurar, ele executará:

```bash
php artisan ad:sync-users
```

### Resultado Esperado

Se tudo estiver correto, você verá:

```
🔄 Iniciando sincronização de usuários do Active Directory...
📡 Conectando ao Active Directory...
✅ Sincronização concluída!

┌─────────────────────────────┬───────┐
│ Métrica                    │ Valor │
├─────────────────────────────┼───────┤
│ Total de usuários no AD     │ 150   │
│ Usuários sincronizados      │ 150   │
│ Erros                       │ 0     │
└─────────────────────────────┴───────┘
```

### Possíveis Erros e Soluções

#### Erro: "Invalid credentials"
- **Causa**: Senha incorreta ou usuário não encontrado
- **Solução**: Verificar credenciais e DN do usuário

#### Erro: "Operations error"
- **Causa**: Permissões insuficientes
- **Solução**: Revisar Passo 2 (Configurar Permissões)

#### Erro: "Can't contact LDAP server"
- **Causa**: Firewall bloqueando ou servidor inacessível
- **Solução**: Verificar conectividade de rede (Passo 3.2)

---

## 🔒 Segurança e Boas Práticas

### ✅ Recomendações

1. **Senha Forte**: Use uma senha complexa (mínimo 16 caracteres, com maiúsculas, minúsculas, números e símbolos)
2. **Password Never Expires**: ✅ Habilitado (evita interrupções)
3. **User Cannot Change Password**: ✅ Habilitado (segurança)
4. **Permissões Mínimas**: Apenas leitura, nunca escrita ou deleção
5. **OU Dedicada**: Use uma OU específica para Service Accounts (melhor organização)
6. **Documentação**: Mantenha as credenciais em local seguro (gerenciador de senhas)

### ⚠️ Não Fazer

- ❌ Não dar permissões de administrador
- ❌ Não permitir que o usuário faça login interativo
- ❌ Não compartilhar a senha por email não criptografado
- ❌ Não usar a mesma senha de outros serviços

---

## 📞 Suporte

Em caso de dúvidas ou problemas:

1. Verifique os logs da aplicação: `storage/logs/laravel.log`
2. Teste a conexão LDAP (Passo 3)
3. Verifique as permissões (Passo 2)
4. Entre em contato com o desenvolvedor

---

## 📋 Checklist Final

Antes de considerar concluído, verifique:

- [ ] Usuário de serviço criado (`svc_sistema_chamados`)
- [ ] Senha forte definida e anotada em local seguro
- [ ] Permissões de leitura configuradas
- [ ] Teste de conexão LDAP bem-sucedido
- [ ] Credenciais fornecidas ao desenvolvedor
- [ ] Sincronização testada e funcionando
- [ ] Documentação atualizada

---

**Documento criado em**: 12/11/2025  
**Versão**: 1.0  
**Contato**: Time de Desenvolvimento






