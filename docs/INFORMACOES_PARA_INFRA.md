# 📧 Informações para Configuração AD - Infraestrutura

## 🎯 Resumo

Precisamos configurar um usuário de serviço no Active Directory para permitir que o sistema de chamados sincronize automaticamente todos os usuários do AD.

---

## 📋 O Que Precisa Ser Feito

1. Criar um usuário de serviço no AD
2. Configurar permissões de leitura
3. Fornecer credenciais para configuração

**Tempo estimado**: 15-30 minutos

---

## 🔧 Detalhes Técnicos

### Servidores AD
- **Servidor 1**: `192.168.1.41` (VMAD)
- **Servidor 2**: `192.168.1.50` (VMADSEC)
- **Domínio**: `prtbg.local`
- **Base DN**: `DC=prtbg,DC=local`

### Usuário de Serviço Sugerido
- **Nome**: `svc_sistema_chamados`
- **OU**: `Service Accounts` (ou `Users` se preferir)
- **Permissões**: Apenas leitura de objetos User e atributos

### Portas Necessárias
- **389** (LDAP) - Já deve estar aberta
- **636** (LDAPS) - Opcional, para SSL

---

## 📝 Passo a Passo Completo

Consulte o documento: **`docs/PASSO_A_PASSO_INFRA_AD.md`**

Este documento contém:
- ✅ Instruções detalhadas passo a passo
- ✅ Screenshots e comandos PowerShell
- ✅ Troubleshooting de erros comuns
- ✅ Checklist de validação

---

## ⚙️ Informações que Precisamos Receber

Após a configuração, envie:

```
Usuário: [nome do usuário de serviço]
Senha: [senha definida]
DN Completo: [distinguishedName do usuário]
```

**Formato de envio**: Via canal seguro (não por email não criptografado)

---

## 🧪 Teste Rápido (PowerShell)

Após criar o usuário, teste com:

```powershell
$username = "svc_sistema_chamados@prtbg.local"
$password = "senha" | ConvertTo-SecureString -AsPlainText -Force
$cred = New-Object System.Management.Automation.PSCredential($username, $password)

$searcher = [adsisearcher]"(&(objectClass=user)(objectCategory=person))"
$searcher.SearchRoot = [adsi]"LDAP://DC=prtbg,DC=local"
$results = $searcher.FindAll()
Write-Host "Usuários encontrados: $($results.Count)"
```

Se retornar um número > 0, está funcionando! ✅

---

## ❓ Dúvidas?

Consulte o documento completo ou entre em contato com o time de desenvolvimento.

---

**Prioridade**: Média  
**Prazo sugerido**: 1-2 dias úteis






