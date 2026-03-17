# 📋 Documentação Completa - Sistema de Chamados Printbag

## 🎯 Visão Geral

O **Sistema de Chamados Printbag** é uma plataforma completa de gestão de solicitações e atendimento desenvolvida especificamente para a Printbag Embalagens. O sistema permite que colaboradores abram chamados para diferentes áreas da empresa, acompanhem o status de suas solicitações e recebam atendimento organizado e eficiente.

### Tecnologias Utilizadas

- **Backend**: Laravel 11 (PHP 8.2+)
- **Frontend**: Blade Templates + Tailwind CSS + Alpine.js
- **Banco de Dados**: MySQL 8+ / MariaDB 10.11+
- **Autenticação**: Integração com Active Directory (LDAP) + Laravel Sanctum
- **Arquitetura**: MVC (Model-View-Controller)

---

## 🚀 Funcionalidades Principais

### 1. **Gestão Completa de Chamados**
- Abertura de chamados com formulários específicos por tipo
- Atribuição automática de áreas responsáveis
- Rastreamento completo do ciclo de vida do chamado
- Histórico detalhado de eventos e alterações
- Sistema de comentários públicos e notas internas
- Upload seguro de anexos

### 2. **Sistema de SLA Inteligente**
- Cálculo automático de prazos baseado em tipo de chamado e prioridade
- Alertas visuais para chamados próximos do vencimento
- Indicadores de conformidade com SLA
- Métricas de desempenho por área e atendente

### 3. **Visualizações Flexíveis**
- **Fila de Chamados**: Lista filtrada de chamados não atribuídos
- **Kanban Board**: Visualização em colunas (Fila, Em Andamento, Aguardando Solicitante, Finalizados)
- **Dashboard Executivo**: Gráficos e métricas avançadas
- **Meus Chamados**: Visualização dos próprios chamados

### 4. **Integração com Active Directory**
- Autenticação via AD (Single Sign-On)
- Sincronização automática de usuários no login
- Mapeamento automático de grupos AD para perfis do sistema
- Sincronização em massa opcional

### 5. **Sistema de Perfis e Permissões**
- Perfis customizáveis com acesso a múltiplas áreas
- Controle granular de permissões por perfil
- Atribuição de áreas atendidas por perfil

### 6. **Notificações e Comunicação**
- Notificações em tempo real
- E-mails automáticos para eventos importantes
- Alertas de SLA e prazos

### 7. **Avaliação de Atendimento**
- Sistema de avaliação de satisfação
- Métricas de qualidade do atendimento
- Feedback dos solicitantes

---

## 📝 Tipos de Chamados Disponíveis

O sistema possui **mais de 30 tipos diferentes de chamados**, organizados por áreas:

### 🖥️ **Área: TI (Tecnologia da Informação)**
1. **Sistemas e Programas**: Solicitações relacionadas a sistemas, programas e softwares
2. **Equipamentos e Periféricos**: Solicitações de equipamentos, computadores, impressoras, etc.
3. **Internet e Comunicação**: Problemas de internet, rede, comunicação
4. **Liberação de Acessos**: Solicitação de acesso a sistemas, pastas, permissões
5. **Novo Colaborador**: Cadastro de novo colaborador no ambiente de TI
6. **Substituição/Aquisição**: Substituição ou aquisição de equipamentos

### 🛒 **Área: Compras**
7. **Solicitação de Compra**: Requisições de compra de materiais, serviços, etc.
8. **Solicitação de Amostra**: Solicitação de amostras de produtos
9. **Cadastro de Item**: Cadastro de novos itens no sistema
10. **Cadastro de Fornecedor**: Cadastro de novos fornecedores

### 👥 **Área: Gente e Gestão (RH)**
11. **Abertura de Vaga**: Solicitação de abertura de nova vaga
12. **Movimentação de Pessoal**: Transferências, promoções, mudanças de cargo
13. **Solicitação de Desligamento**: Processo de desligamento de colaborador
14. **Solicitação de Férias**: Requisição de férias
15. **Medidas Disciplinares**: Aplicação de medidas disciplinares
16. **Benefícios**: Solicitações relacionadas a benefícios
17. **Solicitação de Treinamento**: Requisição de treinamentos
18. **Solicitação de Comunicados**: Publicação de comunicados
19. **Solicitação de Hora Extra**: Requisição de horas extras
20. **Lançamentos na Folha**: Lançamentos diversos na folha de pagamento
21. **Atestados e Declarações Médicas**: Gestão de atestados e declarações

### 💰 **Área: Financeiro**
22. **Reembolso**: Solicitação de reembolso de despesas
23. **Adiantamento**: Solicitação de adiantamento
24. **Pagamento Geral**: Outros tipos de pagamento
25. **Devolução de Clientes**: Processo de devolução
26. **Pagamento de Importações**: Pagamentos relacionados a importações
27. **RH (Financeiro)**: Solicitações de RH relacionadas ao financeiro
28. **Contabilidade**: Solicitações contábeis

### 📦 **Área: Logística**
29. **RRL - Reclamação Logística**: Registro de reclamações logísticas
30. **RRI - Reclamação Interna**: Registro de reclamações internas
31. **RRQ - Reclamação de Qualidade**: Registro de reclamações de qualidade

### 🎨 **Área: Pré Impressão**
32. **Gabarito**: Solicitação de gabarito
33. **Layout**: Solicitação de layout
34. **Mockup**: Solicitação de mockup
35. **Mockup Impresso**: Solicitação de mockup impresso
36. **Puxada de Cor**: Solicitação de puxada de cor
37. **3D/Site**: Solicitação de 3D ou site
38. **Prova Contratual**: Solicitação de prova contratual
39. **Impressão**: Solicitação de impressão
40. **Desenvolvimento de Produto**: Solicitação de desenvolvimento de produto

### 📄 **Chamados Gerais**
41. **Chamado Geral**: Para solicitações que não se enquadram em nenhum tipo específico

---

## 👤 Perfis de Usuário e Permissões

### 🔴 **Administrador**
- **Acesso Total**: Controle completo sobre o sistema
- **Gestão de Usuários**: Criar, editar e desativar usuários
- **Gestão de Categorias**: Criar e gerenciar categorias de chamados
- **Gestão de SLAs**: Configurar regras de SLA por tipo e prioridade
- **Gestão de Equipes**: Criar e gerenciar equipes
- **Gestão de Perfis**: Criar perfis customizados com acesso a áreas
- **Visualização**: Acesso a todos os chamados do sistema
- **Atribuição**: Pode atribuir chamados a qualquer atendente
- **Relatórios**: Acesso a todos os relatórios e métricas

### 🟡 **Gestor**
- **Gestão de Equipes**: Gerenciar equipes e membros
- **Gestão de SLAs**: Configurar SLAs para suas áreas
- **Visualização**: Visualizar chamados das áreas gerenciadas
- **Atribuição**: Atribuir chamados aos atendentes da equipe
- **Relatórios**: Acesso a relatórios das áreas gerenciadas
- **Métricas**: Visualizar métricas de desempenho da equipe

### 🟢 **Atendente**
- **Fila de Chamados**: Visualizar chamados não atribuídos das áreas atendidas
- **Assumir Chamados**: Assumir atendimento de chamados da fila
- **Atualização de Status**: Alterar status dos chamados atribuídos
- **Comentários**: Adicionar comentários públicos e notas internas
- **Anexos**: Fazer upload de anexos
- **Finalização**: Finalizar chamados com resumo obrigatório
- **Visualização**: Visualizar apenas chamados das áreas atendidas

### 🔵 **Usuário**
- **Abertura de Chamados**: Criar novos chamados
- **Visualização**: Visualizar apenas os próprios chamados
- **Comentários**: Adicionar comentários públicos nos próprios chamados
- **Anexos**: Fazer upload de anexos nos próprios chamados
- **Avaliação**: Avaliar o atendimento recebido

---

## 🔄 Fluxo de Trabalho de um Chamado

### 1. **Abertura do Chamado**
1. Usuário acessa o sistema e clica em "Novo Chamado"
2. Seleciona a área de atendimento (ex: TI, Compras, RH)
3. Seleciona o tipo específico de chamado
4. Preenche o formulário com as informações necessárias
5. Anexa arquivos se necessário
6. Submete o chamado

**O que acontece automaticamente:**
- Sistema gera código único do chamado (ex: TK000001)
- Área responsável é atribuída automaticamente
- SLA é calculado baseado no tipo e prioridade
- Chamado aparece na fila da área correspondente
- Notificações são enviadas aos atendentes da área

### 2. **Atribuição e Início do Atendimento**
1. Atendente acessa a **Fila de Chamados** (`/queue`)
2. Visualiza apenas chamados não atribuídos da sua área
3. Seleciona um chamado e clica em **"Assumir Atendimento"**

**O que acontece automaticamente:**
- Chamado é atribuído ao atendente
- Status muda para "Em Andamento"
- Data/hora de atribuição é registrada
- Evento é registrado na timeline do chamado
- Solicitante recebe notificação

### 3. **Atendimento e Interação**
Durante o atendimento, o atendente pode:

- **Adicionar Comentários**: Comunicar progresso ou solicitar informações
- **Marcar como "Aguardando Solicitante"**: Quando precisa de resposta do usuário
- **Adicionar Anexos**: Enviar arquivos, documentos, evidências
- **Adicionar Notas Internas**: Comentários visíveis apenas para atendentes
- **Delegar**: Transferir chamado para outro atendente
- **Retornar para Fila**: Devolver chamado não atribuído

### 4. **Finalização**
1. Atendente resolve o problema/solicitação
2. Clica em **"Finalizar Chamado"**
3. Preenche o **Resumo da Resolução** (obrigatório)
4. Submete a finalização

**O que acontece automaticamente:**
- Status muda para "Finalizado"
- Data/hora de resolução é registrada
- SLA de resolução é verificado
- Solicitante recebe notificação
- Chamado fica disponível para avaliação

### 5. **Avaliação (Opcional)**
1. Solicitante recebe notificação de chamado finalizado
2. Acessa o chamado e pode avaliar o atendimento
3. Preenche nota (1 a 5 estrelas) e comentários
4. Avaliação é registrada para métricas de qualidade

---

## 📊 Sistema de SLA (Service Level Agreement)

### Como Funciona

O sistema calcula automaticamente os prazos de resposta e resolução baseado em:

1. **Tipo de Chamado**: Cada tipo pode ter SLAs específicos
2. **Prioridade**: Baixa, Média, Alta, Crítica
3. **Categoria**: Fallback caso não haja SLA específico para o tipo

### Exemplos de SLA

- **TI + Crítica**: 15min para primeira resposta, 1h para resolução
- **TI + Alta**: 1h para primeira resposta, 4h para resolução
- **Compras + Média**: 2h para primeira resposta, 8h para resolução
- **RH + Baixa**: 4h para primeira resposta, 24h para resolução

### Indicadores Visuais

- 🟢 **Verde**: Dentro do prazo
- 🟡 **Amarelo**: Próximo do vencimento (menos de 2 horas)
- 🔴 **Vermelho**: Vencido

### Métricas de SLA

- Taxa de conformidade (% de chamados dentro do prazo)
- Tempo médio de resposta
- Tempo médio de resolução
- Chamados vencidos
- Chamados próximos do vencimento

---

## 🎨 Interface e Visualizações

### 1. **Dashboard Principal**
- **Cards de Métricas**: Meus chamados, Atribuídos, Vencidos, A vencer
- **Chamados Recentes**: Lista dos últimos chamados
- **Indicadores de SLA**: Status visual dos prazos
- **Performance por Área**: Métricas de cada área
- **Top Atendentes**: Ranking de atendentes mais produtivos

### 2. **Fila de Chamados** (`/queue`)
- **Filtro Padrão**: Exibe apenas chamados **não atribuídos**
- **Filtros Disponíveis**:
  - Status (Aberto, Em Andamento, Aguardando, Finalizado)
  - Prioridade (Baixa, Média, Alta, Crítica)
  - Categoria
  - Área
  - "Atribuídos a mim" (para ver seus próprios chamados)
- **Ações Rápidas**: Assumir, Visualizar, Filtrar

### 3. **Kanban Board** (`/tickets/kanban`)
- **Visualização em Colunas**:
  - 📋 **Fila**: Chamados não atribuídos
  - 🔄 **Em Andamento**: Chamados em atendimento
  - ⏸️ **Aguardando Solicitante**: Aguardando resposta do usuário
  - ✅ **Finalizados**: Chamados concluídos
- **Drag and Drop**: Arraste cards entre colunas para alterar status
- **Modal de Detalhes**: Clique no card para ver detalhes completos
- **Filtros**: Por área, prioridade, status

### 4. **Meus Chamados** (`/tickets`)
- Lista de todos os chamados do usuário logado
- Filtros por status, prioridade, categoria
- Busca por código ou título
- Visualização de detalhes completos

### 5. **Detalhes do Chamado** (`/tickets/{codigo}`)
- **Informações Principais**:
  - Código, título, descrição completa
  - Status, prioridade, área, categoria
  - Solicitante e atendente responsável
  - Datas importantes (criação, atribuição, resolução)
  - SLA (prazo de resposta e resolução)
- **Timeline de Eventos**: Histórico completo de todas as ações
- **Comentários**: Comentários públicos e notas internas
- **Anexos**: Lista de arquivos anexados com download
- **Ações Disponíveis** (conforme permissões):
  - Assumir atendimento
  - Adicionar comentário
  - Marcar como aguardando
  - Finalizar chamado
  - Delegar
  - Retornar para fila

---

## 🔐 Integração com Active Directory

### Autenticação Automática

O sistema está integrado com o Active Directory da empresa, permitindo:

- **Single Sign-On (SSO)**: Usuários fazem login com suas credenciais do Windows/AD
- **Sincronização Automática**: No primeiro login, o sistema:
  - Autentica no AD
  - Busca dados do usuário (nome, email, grupos)
  - Cria/atualiza o usuário no sistema
  - Mapeia grupos AD para perfis do sistema
  - Faz login automaticamente

### Mapeamento de Grupos AD → Perfis

O sistema mapeia automaticamente grupos do AD para perfis:

- `Domain Admins` ou `Administradores` → **Admin**
- `Gestores` → **Gestor**
- `Atendentes` → **Atendente**
- Outros grupos → **Usuário** (padrão)

### Sincronização em Massa (Opcional)

Para sincronizar todos os usuários do AD de uma vez:

```bash
php artisan ad:sync-users
```

**Requisitos:**
- Credenciais de serviço no AD (usuário com permissão de leitura)
- Configuração no `.env`:
  ```
  LDAP_USERNAME=svc_sistema_chamados
  LDAP_PASSWORD=senha_do_usuario_servico
  ```

---

## 📈 Métricas e Relatórios

### Dashboard Executivo

- **Gráficos de Tendência**: Evolução de chamados ao longo do tempo
- **Distribuição por Área**: Quantidade de chamados por área
- **Conformidade de SLA**: Taxa de chamados dentro do prazo
- **Performance de Atendentes**: Métricas individuais
- **Distribuição de Status**: Gráfico de pizza com status dos chamados

### Métricas Disponíveis

- Total de chamados
- Chamados do mês
- Chamados abertos
- Chamados em andamento
- Chamados aguardando solicitante
- Chamados finalizados
- Chamados vencidos
- Chamados próximos do vencimento
- Tempo médio de resolução
- Taxa de conformidade de SLA
- Taxa de satisfação
- Performance por área
- Top atendentes

---

## 🛡️ Segurança e Proteções

### Proteções Implementadas

1. **Rate Limiting**: Limite de requisições por minuto para prevenir abuso
   - Criação de chamados: 10 por minuto
   - Upload de anexos: 5 por minuto
   - Comentários: 50 por minuto

2. **Proteção contra Reenvio de Formulário**:
   - Chave única de sessão para cada submissão
   - Verificação de duplicação (mesmo usuário, título e tipo em 5 minutos)
   - Redirecionamento HTTP 303 para prevenir reenvio no refresh

3. **Sanitização de Dados**:
   - Todos os inputs são sanitizados antes de salvar
   - Proteção contra XSS (Cross-Site Scripting)
   - Validação rigorosa de uploads

4. **Controle de Acesso**:
   - Políticas de autorização por perfil
   - Verificação de permissões em todas as ações
   - Logs de auditoria para ações importantes

5. **Upload Seguro de Arquivos**:
   - Validação de tipo e tamanho
   - Armazenamento isolado
   - Nomes de arquivo sanitizados

---

## 📱 Como Usar o Sistema

### Para Usuários (Abrir um Chamado)

1. **Acesse o sistema** com suas credenciais do AD
2. Clique em **"Novo Chamado"** no menu
3. **Selecione a área** de atendimento (ex: TI, Compras, RH)
4. **Selecione o tipo** de chamado específico
5. **Preencha o formulário** com todas as informações solicitadas
6. **Anexe arquivos** se necessário (você verá confirmação "Arquivo anexado com sucesso")
7. Clique em **"Criar Chamado"**
8. Anote o **código do chamado** gerado (ex: TK000001)
9. Você receberá notificações sobre atualizações do chamado

### Para Atendentes (Atender Chamados)

1. **Acesse a Fila** (`/queue`) ou **Kanban** (`/tickets/kanban`)
2. Na fila, você verá apenas chamados **não atribuídos** da sua área
3. **Clique em um chamado** para ver detalhes
4. Clique em **"Assumir Atendimento"** para se tornar responsável
5. **Adicione comentários** conforme o progresso
6. Se precisar de informações do solicitante, clique em **"Marcar como Aguardando Solicitante"**
7. Quando resolver, clique em **"Finalizar Chamado"** e preencha o resumo
8. O solicitante receberá notificação e poderá avaliar o atendimento

### Para Gestores e Administradores

1. **Dashboard**: Acompanhe métricas gerais do sistema
2. **Gestão de Usuários** (`/admin/users`): Criar e gerenciar usuários
3. **Gestão de Categorias** (`/admin/categories`): Criar categorias de chamados
4. **Gestão de SLAs** (`/admin/slas`): Configurar prazos por tipo e prioridade
5. **Gestão de Equipes** (`/admin/teams`): Criar e gerenciar equipes
6. **Gestão de Perfis** (`/admin/profiles`): Criar perfis com acesso a áreas específicas
7. **Relatórios**: Acesse o Dashboard Executivo para análises avançadas

---

## 🔔 Notificações

### Tipos de Notificações

- **Chamado Criado**: Notifica atendentes da área quando novo chamado é criado
- **Chamado Atribuído**: Notifica solicitante quando chamado é assumido
- **Comentário Adicionado**: Notifica quando há novo comentário
- **Status Alterado**: Notifica sobre mudanças de status
- **Chamado Finalizado**: Notifica solicitante quando chamado é finalizado
- **Aviso de SLA**: Alerta quando chamado está próximo do vencimento
- **Chamado Vencido**: Alerta quando SLA foi ultrapassado

### Canais de Notificação

- **Notificações no Sistema**: Badge no menu com contador
- **E-mails**: Enviados para eventos importantes
- **Timeline**: Histórico completo de eventos no chamado

---

## 📎 Anexos e Arquivos

### Funcionalidades

- **Upload Múltiplo**: Anexe vários arquivos de uma vez
- **Validação**: Tipos e tamanhos permitidos são validados
- **Download Seguro**: Arquivos são baixados com verificação de permissões
- **Visualização**: Lista de todos os anexos com informações (nome, tamanho, data)
- **Exclusão**: Apenas quem anexou ou administradores podem excluir

### Formatos Suportados

- Documentos: PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX
- Imagens: JPG, JPEG, PNG, GIF
- Outros: TXT, CSV, ZIP, RAR

---

## 🎯 Dicas e Boas Práticas

### Para Solicitantes

- ✅ **Seja Específico**: Descreva o problema ou solicitação com detalhes
- ✅ **Anexe Evidências**: Fotos, prints, documentos ajudam muito
- ✅ **Responda Rapidamente**: Quando o atendente solicitar informações, responda o quanto antes
- ✅ **Avalie o Atendimento**: Sua avaliação ajuda a melhorar o serviço

### Para Atendentes

- ✅ **Assuma Rapidamente**: Assuma chamados da fila assim que possível
- ✅ **Comunique-se**: Mantenha o solicitante informado do progresso
- ✅ **Use Notas Internas**: Para comunicação entre atendentes sem expor ao solicitante
- ✅ **Respeite o SLA**: Monitore os prazos e priorize chamados próximos do vencimento
- ✅ **Resumo Detalhado**: Ao finalizar, descreva claramente o que foi feito

### Para Gestores

- ✅ **Configure SLAs Realistas**: Defina prazos adequados para cada tipo de chamado
- ✅ **Monitore Métricas**: Acompanhe o dashboard regularmente
- ✅ **Organize Perfis**: Configure perfis com acesso às áreas corretas
- ✅ **Treine a Equipe**: Garanta que todos saibam usar o sistema

---

## 🆘 Suporte e Contato

### Em caso de problemas:

1. **Verifique a documentação** disponível no sistema
2. **Entre em contato** com o administrador do sistema
3. **Abra um chamado** de TI se o problema for técnico

### Recursos Adicionais

- **Documentação Técnica**: Disponível em `/docs` para desenvolvedores
- **Guia de Integração AD**: Documentação completa sobre integração com Active Directory
- **API REST**: Endpoints disponíveis para integração com outros sistemas

---

## 📝 Conclusão

O Sistema de Chamados Printbag é uma solução completa e robusta para gestão de solicitações internas. Com interface intuitiva, integração com AD, sistema de SLA inteligente e múltiplas visualizações, o sistema oferece uma experiência eficiente tanto para solicitantes quanto para atendentes.

O sistema está em constante evolução, com melhorias e novas funcionalidades sendo adicionadas regularmente para atender às necessidades da empresa.

---

**Desenvolvido por:** Pedro Levorato  
**Versão:** 1.0  
**Última Atualização:** 2025

---

*Esta documentação foi criada para facilitar o entendimento e uso do sistema por todos os colaboradores da Printbag Embalagens.*



