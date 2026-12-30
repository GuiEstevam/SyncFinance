# Regras de Negócio - Sistema Financeiro Colaborativo

## 📋 Índice

1. [Regras de Usuários](#regras-de-usuários)
2. [Regras de Movimentações](#regras-de-movimentações)
3. [Regras de Categorias](#regras-de-categorias)
4. [Regras de Saldo e Fluxo de Caixa](#regras-de-saldo-e-fluxo-de-caixa)
5. [Regras de Metas Financeiras](#regras-de-metas-financeiras)
6. [Regras de Relatórios](#regras-de-relatórios)
7. [Regras de Segurança](#regras-de-segurança)
8. [Regras de Auditoria](#regras-de-auditoria)

---

## 👥 Regras de Usuários

### RN001: Tipos de Usuário
- **RN001.1**: O sistema deve suportar três tipos de usuário: Administrador, Usuário Principal e Usuário Secundário
- **RN001.2**: Apenas um usuário pode ser Administrador por instalação do sistema
- **RN001.3**: Apenas um usuário pode ser Usuário Principal por instalação do sistema
- **RN001.4**: Podem existir múltiplos Usuários Secundários por instalação

### RN002: Cadastro de Usuários
- **RN002.1**: O primeiro usuário do sistema é automaticamente definido como Administrador
- **RN002.2**: O Administrador pode promover um usuário secundário a Usuário Principal
- **RN002.3**: Apenas o Usuário Principal pode convidar novos usuários secundários
- **RN002.4**: Convites de usuários devem ser enviados por email
- **RN002.5**: Convites expiram em 7 dias corridos
- **RN002.6**: Usuários convidados devem aceitar os termos de uso antes do cadastro
- **RN002.7**: Contas que já existem se vinculam como parceiras só por convite dentro do app, e nada é compartilhado até a outra pessoa aceitar. O convite expira em 7 dias, e cada pessoa tem no máximo um enviado pendente, que pode cancelar
- **RN002.8**: Quem convida recebe sempre a mesma resposta, exista ou não uma conta livre com o e-mail informado. Se o convite for recusado, é avisado e só pode convidar o mesmo e-mail de novo após 7 dias
- **RN002.9**: Aceitar um convite encerra os outros das duas pessoas. Qualquer uma pode desfazer o vínculo na hora, e a outra é avisada

### RN003: Permissões de Usuário
- **RN003.1**: Administrador tem acesso total ao sistema
- **RN003.2**: Usuário Principal pode:
  - Criar, editar e excluir todas as movimentações
  - Aprovar/rejeitar movimentações pendentes
  - Criar e gerenciar categorias
  - Definir metas financeiras
  - Acessar todos os relatórios
  - Convidar usuários secundários
- **RN003.3**: Usuário Secundário pode:
  - Visualizar todas as movimentações
  - Criar movimentações (que ficam pendentes)
  - Editar apenas suas próprias movimentações pendentes
  - Visualizar relatórios básicos
  - Sugerir novas categorias

### RN004: Status de Usuário
- **RN004.1**: Usuários podem ter status: Ativo, Inativo ou Pendente
- **RN004.2**: Usuários Pendentes não podem fazer login
- **RN004.3**: Usuários Inativos mantêm acesso apenas para visualização
- **RN004.4**: Apenas Administrador pode alterar status de usuários

---

## 💰 Regras de Movimentações

### RN005: Tipos de Movimentação
- **RN005.1**: O sistema deve suportar quatro tipos: Receita, Despesa, Transferência e Investimento
- **RN005.2**: Receitas sempre aumentam o saldo disponível
- **RN005.3**: Despesas sempre diminuem o saldo disponível
- **RN005.4**: Transferências não afetam o saldo total (movimentação interna)
- **RN005.5**: Investimentos são separados do fluxo de caixa principal

### RN006: Validação de Movimentações
- **RN006.1**: Valor deve ser obrigatório e maior que zero
- **RN006.2**: Valor deve ter máximo 2 casas decimais
- **RN006.3**: Data deve ser obrigatória e não pode ser futura (exceto investimentos)
- **RN006.4**: Categoria deve ser obrigatória e existir no sistema
- **RN006.5**: Descrição é obrigatória para valores acima de R$ 100,00
- **RN006.6**: Descrição deve ter mínimo 5 caracteres e máximo 500 caracteres

### RN007: Estados de Movimentação
- **RN007.1**: Movimentações podem ter status: Pendente, Aprovada, Rejeitada ou Cancelada
- **RN007.2**: Movimentações criadas por Usuário Principal são automaticamente Aprovadas
- **RN007.3**: Movimentações criadas por Usuário Secundário ficam Pendentes
- **RN007.4**: Apenas Usuário Principal pode aprovar/rejeitar movimentações pendentes
- **RN007.5**: Movimentações Pendentes não afetam o saldo até serem aprovadas
- **RN007.6**: Movimentações Rejeitadas não podem ser editadas, apenas canceladas
- **RN007.7**: Sem parceiro vinculado, movimentações são automaticamente Aprovadas, e o criador pode corrigi-las (RN008.1) ou excluí-las
- **RN007.8**: Com parceiro, quem recusa é o parceiro do criador; a Rejeitada não afeta o saldo e o criador é avisado e pode excluí-la
- **RN007.9**: O parceiro pode pedir revisão de uma Pendente. A Em revisão não afeta o saldo, aparece no Início para os dois, e o criador pode corrigi-la ou excluí-la; ao ser corrigida, volta a Pendente e o parceiro é avisado. O parceiro também pode aprová-la ou recusá-la sem esperar a correção

### RN008: Edição de Movimentações
- **RN008.1**: Movimentações Aprovadas não podem ser editadas após 30 dias
- **RN008.2**: Movimentações Pendentes podem ser editadas pelo criador
- **RN008.3**: Movimentações Rejeitadas não podem ser editadas
- **RN008.4**: Edição de movimentação aprovada cria nova versão pendente
- **RN008.5**: Exclusão de movimentação aprovada requer confirmação dupla

---

## 📂 Regras de Categorias

### RN009: Estrutura de Categorias
- **RN009.1**: Categorias devem ser hierárquicas (pai/filho)
- **RN009.2**: Categorias pai não podem ter movimentações diretas
- **RN009.3**: Categorias filho devem ter pelo menos uma categoria pai
- **RN009.4**: Máximo de 3 níveis de hierarquia
- **RN009.5**: Categorias devem ter tipo específico: Receita, Despesa ou Transferência

### RN010: Categorias Padrão
- **RN010.1**: Sistema deve criar categorias padrão na instalação inicial
- **RN010.2**: Categorias padrão não podem ser excluídas
- **RN010.3**: Categorias padrão podem ser desativadas
- **RN010.4**: Usuários podem criar categorias personalizadas
- **RN010.5**: Categorias personalizadas são compartilhadas entre parceiros vinculados: os dois veem e usam. Sem o vínculo, cada um volta a ver só as suas, e as movimentações existentes mantêm a categoria

### RN011: Gestão de Categorias
- **RN011.1**: Não é possível excluir categoria com movimentações associadas
- **RN011.2**: Categorias podem ser desativadas (soft delete)
- **RN011.3**: Categorias desativadas não aparecem em novos cadastros
- **RN011.4**: Movimentações existentes mantêm referência à categoria desativada
- **RN011.5**: Qualquer usuário pode criar categorias; apenas quem criou pode editar, desativar ou excluir

---

## 💳 Regras de Saldo e Fluxo de Caixa

### RN012: Cálculo de Saldo
- **RN012.1**: Saldo atual = Soma de receitas aprovadas - Soma de despesas aprovadas
- **RN012.2**: Saldo pendente = Saldo atual + Movimentações pendentes
- **RN012.3**: Transferências não afetam o saldo total
- **RN012.4**: Investimentos são calculados separadamente
- **RN012.5**: Saldo deve ser atualizado em tempo real

### RN013: Fluxo de Caixa
- **RN013.1**: Fluxo considera apenas movimentações efetivadas (aprovadas)
- **RN013.2**: Investimentos são excluídos do fluxo principal
- **RN013.3**: Transferências internas são excluídas do fluxo
- **RN013.4**: Fluxo deve ser calculado por período (diário, mensal, anual)
- **RN013.5**: Fluxo negativo deve gerar alerta para usuários

### RN014: Validação de Saldo
- **RN014.1**: Saldo não pode ser negativo sem autorização especial
- **RN014.2**: Movimentações que resultariam em saldo negativo ficam pendentes
- **RN014.3**: Usuário Principal pode autorizar saldo negativo
- **RN014.4**: Saldo negativo deve gerar notificação diária
- **RN014.5**: Histórico de saldo deve ser mantido por 2 anos

---

## 🎯 Regras de Metas Financeiras

### RN015: Tipos de Meta
- **RN015.1**: Meta de Economia: Valor específico a ser economizado
- **RN015.2**: Meta de Gastos: Limite máximo de gastos por categoria/período
- **RN015.3**: Meta de Receita: Valor mínimo de receita por período
- **RN015.4**: Meta de Investimento: Valor específico para investimentos

### RN016: Criação de Metas
- **RN016.1**: Apenas Usuário Principal pode criar metas
- **RN016.2**: Metas devem ter valor alvo obrigatório
- **RN016.3**: Metas devem ter período definido (mensal, anual, personalizado)
- **RN016.4**: Metas podem ter data de início e fim
- **RN016.5**: Metas ativas não podem ter período sobreposto

### RN017: Acompanhamento de Metas
- **RN017.1**: Progresso deve ser calculado automaticamente
- **RN017.2**: Notificação quando meta atinge 80% do progresso
- **RN017.3**: Notificação quando meta é atingida
- **RN017.4**: Notificação quando meta está em risco (menos de 50% do tempo restante)
- **RN017.5**: Metas vencidas devem ser arquivadas automaticamente

---

## 📊 Regras de Relatórios

### RN018: Tipos de Relatório
- **RN018.1**: Dashboard: Visão geral com indicadores principais
- **RN018.2**: Relatório Mensal: Resumo detalhado do mês
- **RN018.3**: Relatório Anual: Análise completa do ano
- **RN018.4**: Relatório por Categoria: Gastos detalhados por categoria
- **RN018.5**: Relatório de Metas: Progresso das metas financeiras

### RN019: Filtros de Relatório
- **RN019.1**: Período deve ser obrigatório (data início/fim)
- **RN019.2**: Filtro por categoria deve permitir múltipla seleção
- **RN019.3**: Filtro por tipo de movimentação deve ser opcional
- **RN019.4**: Filtro por usuário deve estar disponível para Administrador
- **RN019.5**: Filtro por valor deve permitir faixa mínima/máxima

### RN020: Acesso a Relatórios
- **RN020.1**: Administrador tem acesso a todos os relatórios
- **RN020.2**: Usuário Principal tem acesso a todos os relatórios
- **RN020.3**: Usuário Secundário tem acesso apenas a relatórios básicos
- **RN020.4**: Relatórios devem ser gerados em tempo real
- **RN020.5**: Relatórios podem ser exportados em PDF/Excel

---

## 🔒 Regras de Segurança

### RN021: Autenticação
- **RN021.1**: Login deve ser obrigatório para todas as funcionalidades
- **RN021.2**: Senhas devem ter mínimo 8 caracteres
- **RN021.3**: Senhas devem conter pelo menos 1 letra maiúscula, 1 minúscula e 1 número
- **RN021.4**: Senhas devem ser alteradas a cada 90 dias
- **RN021.5**: Após 5 tentativas de login incorretas, conta é bloqueada por 30 minutos

### RN022: Autorização
- **RN022.1**: Todas as ações devem ser verificadas por policies
- **RN022.2**: Middleware deve verificar permissões em todas as rotas
- **RN022.3**: APIs devem ter rate limiting (100 requests/minuto)
- **RN022.4**: Formulários devem ter proteção CSRF
- **RN022.5**: Dados sensíveis devem ser criptografados

### RN023: Validação de Dados
- **RN023.1**: Todos os inputs devem ser validados server-side
- **RN023.2**: Dados devem ser sanitizados para prevenir XSS
- **RN023.3**: Uploads de arquivo devem ser validados por tipo e tamanho
- **RN023.4**: Emails devem ser validados por formato e domínio
- **RN023.5**: Validação deve ser feita em tempo real no frontend

---

## 📝 Regras de Auditoria

### RN024: Log de Ações
- **RN024.1**: Todas as ações críticas devem ser logadas
- **RN024.2**: Logs devem incluir: usuário, ação, timestamp, IP, user agent
- **RN024.3**: Alterações em dados devem registrar valores antigos e novos
- **RN024.4**: Logs devem ser mantidos por 2 anos
- **RN024.5**: Logs devem ser protegidos contra alteração

### RN025: Rastreabilidade
- **RN025.1**: Todas as movimentações devem ter histórico de alterações
- **RN025.2**: Histórico deve mostrar quem fez cada alteração
- **RN025.3**: Alterações devem mostrar diferenças entre versões
- **RN025.4**: Histórico deve ser imutável após criação
- **RN025.5**: Histórico deve ser acessível apenas por usuários autorizados

### RN026: Notificações
- **RN026.1**: Usuários devem ser notificados de ações importantes
- **RN026.2**: Notificações devem ser enviadas por email e sistema
- **RN026.3**: Notificações devem incluir link para ação necessária
- **RN026.4**: Notificações devem ter prazo de validade
- **RN026.5**: Usuários podem configurar preferências de notificação

---

## ⚠️ Regras de Exceção

### RN027: Situações Especiais
- **RN027.1**: Saldo negativo pode ser autorizado pelo Usuário Principal
- **RN027.2**: Movimentações futuras são permitidas apenas para investimentos
- **RN027.3**: Categorias podem ser reativadas se necessário
- **RN027.4**: Metas podem ser estendidas por Usuário Principal
- **RN027.5**: Logs podem ser consultados por Administrador em casos especiais

### RN028: Recuperação de Dados
- **RN028.1**: Movimentações excluídas podem ser recuperadas em 30 dias
- **RN028.2**: Usuários inativos podem ser reativados pelo Administrador
- **RN028.3**: Dados podem ser restaurados de backup em caso de falha
- **RN028.4**: Histórico de alterações deve ser preservado em backups
- **RN028.5**: Recuperação deve ser auditada e logada

---

**Documento criado em**: 2024
**Versão**: 1.0
**Status**: Aprovado
**Próxima revisão**: 6 meses
