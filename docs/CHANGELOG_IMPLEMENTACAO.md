# Changelog de Implementação - GJ Finance Hub

Este documento registra todas as mudanças e implementações realizadas no projeto.

---

## Fevereiro 2026

### Dashboard — Sprint 1: Refatoração visual (base e estrutura)

- **DashboardChart.vue:** Botões de aba dos gráficos passaram a usar tokens do tema (classe `.chart-tab-inactive` em `custom.css`) em vez de `bg-gray-100`/`bg-gray-200`, garantindo consistência em light/dark e esquemas de cores.
- **custom.css:** Incluídas classes utilitárias `.dashboard-card`, `.dashboard-card-header`, `.dashboard-card-body` e `.dashboard-section` para padronizar bordas, sombra e espaçamento dos blocos do dashboard.
- **DashboardCollaborationPending.vue:** Novo componente que extrai o bloco "Aguardando Aprovação" (Pendências de Colaboração), usando apenas tokens do tema e o padrão visual dos outros cards.
- **Dashboard.vue:** Bloco inline de pendências substituído por `<DashboardCollaborationPending />`; aplicadas classes `dashboard-section` nas seções principais; removido import não utilizado (`CategoryIcon`, `formatDate`).

---

## Janeiro 2025

### 🎯 Sprint 5: Metas Financeiras - Implementação Completa

#### Backend
- ✅ Criado `GoalController` com CRUD completo
- ✅ Criado `GoalService` com lógica de negócio (cálculo de progresso, contribuições)
- ✅ Criado `GoalPolicy` para autorização
- ✅ Criados Form Requests: `StoreGoalRequest`, `UpdateGoalRequest`, `AddContributionRequest`
- ✅ Criado Model `FinancialGoal` com relacionamentos e scopes
- ✅ Migration `create_financial_goals_table`
- ✅ Rotas RESTful completas para metas

#### Frontend
- ✅ Criado componente `GoalForm.vue` (formulário de criação/edição)
- ✅ Criado componente `GoalProgress.vue` (barra de progresso visual)
- ✅ Criado componente `GoalCard.vue` (card de listagem)
- ✅ Criado componente `ContributionForm.vue` (formulário de contribuição)
- ✅ Criada página `Goals/Index.vue` (listagem com filtros e estatísticas)
- ✅ Criada página `Goals/Create.vue` (criação de meta)
- ✅ Criada página `Goals/Edit.vue` (edição de meta)
- ✅ Criada página `Goals/Show.vue` (detalhes da meta)
- ✅ Integração com dashboard (metas ativas, notificações)

#### Notificações
- ✅ Alertas de meta próxima do prazo (30 dias)
- ✅ Notificações quando meta atingida
- ✅ Toast notifications para todas as ações

---

### ⚙️ Sprint 6: Configurações e Personalização - Implementação Completa

#### Backend
- ✅ Criado `SettingsController` com métodos completos
- ✅ Criados Form Requests: `UpdateSettingsRequest`, `UpdateNotificationSettingsRequest`
- ✅ Extensão do modelo User com campos de configuração
- ✅ Rotas para todas as configurações

#### Frontend
- ✅ Criada página `Settings/Index.vue` (página centralizada com abas)
- ✅ Criado componente `GeneralSettings.vue` (configurações gerais)
- ✅ Criado componente `NotificationSettings.vue` (configurações de notificações)
- ✅ Criado componente `ApprovalSettings.vue` (configurações de auto-aprovação)
- ✅ Criado componente `ThemeSettings.vue` (configurações de tema)
- ✅ Integração completa com `themeManager.js`

---

### 💬 Sprint 7: Comunicação e Colaboração - Implementação Parcial (60%)

#### Backend - Comentários ✅
- ✅ Migration `create_transaction_comments_table`
- ✅ Model `TransactionComment` com relacionamentos
- ✅ Controller `CommentController` com CRUD completo
- ✅ Policy `CommentPolicy` para autorização
- ✅ Form Requests: `StoreCommentRequest`, `UpdateCommentRequest`
- ✅ Rotas RESTful para comentários

#### Backend - Revisão ✅
- ✅ Lógica de rejeição removida para usuários individuais
- ✅ Status "under_review" implementado
- ✅ "Solicitar Revisão" para casais implementado

#### Frontend - Comentários ✅
- ✅ Componente `CommentList.vue` (lista de comentários)
- ✅ Componente `CommentForm.vue` (formulário de comentário)
- ✅ Componente `CommentItem.vue` (item individual)
- ✅ Integração em `Transactions/Show.vue`

#### Frontend - Revisão ✅
- ✅ Botão "Rejeitar" removido para usuários individuais
- ✅ Botão "Solicitar Revisão" adicionado para casais
- ✅ `Transactions/Show.vue` e `Transactions/Index.vue` atualizados

#### Backend - Notificações ✅ (Fev 2026)
- ✅ Migration `create_notifications_table`
- ✅ Model `Notification` com scopes e relacionamento User
- ✅ `NotificationService` (create, notifyPartner, markAsRead, markAllAsRead, getUnreadCount, getForUser, getRecentUnread; cache 60s)
- ✅ `NotificationController` (index, show, markAsRead, markAllAsRead, unreadCount, recent) com AuthorizesRequests
- ✅ `NotificationPolicy`; Events (TransactionCreated, TransactionApproved, TransactionReviewRequested, CommentCreated, GoalUpcoming) e Listeners NotifyPartner*

#### Frontend - Notificações ✅ (Fev 2026)
- ✅ Badge de não lidas na navbar (UnifiedNavbar; prop compartilhada)
- ✅ `NotificationDropdown.vue` (últimas 10, marcar como lida, "Ver todas")
- ✅ `Notifications/Index.vue` (listagem, filtros, paginação, marcar como lida/todas, loading)
- ✅ `Notifications/Show.vue` (detalhe e link para conteúdo)

---

### 🎨 Melhorias e Ajustes - Sistema de Ícones

#### Implementação do Ionicons
- ✅ Instalado pacote `ionicons` via npm
- ✅ Adicionado CDN do Ionicons no `app.blade.php`
- ✅ Criado componente `IonIcon.vue` (opcional, não usado)
- ✅ Criado utilitário `iconHelper.js` (mapeamento emoji → ionicon)

#### Substituição de Emojis
- ✅ Substituídos emojis por Ionicons em todos os componentes
- ✅ Atualizado `toast.js` (SVGs do Ionicons)
- ✅ Atualizado `Settings/Index.vue` (abas com Ionicons)
- ✅ Atualizado `Settings/ThemeSettings.vue` (temas e esquemas)
- ✅ Atualizado `Goals/Index.vue` (estatísticas e estado vazio)
- ✅ Atualizado `Goals/Show.vue` (ícone da meta)
- ✅ Atualizado `Goals/Create.vue` e `Goals/Edit.vue` (valores padrão)
- ✅ Atualizado `GoalCard.vue` (ícone e avisos)
- ✅ Atualizado `Dashboard.vue` (abas, filtros, metas, cards)
- ✅ Atualizado `Categories/Show.vue` (ícones e badges)
- ✅ Atualizado `Categories/Index.vue` (ícones de categorias)
- ✅ Atualizado `Transactions/Index.vue`, `Transactions/Show.vue`, `Transactions/Create.vue`, `Transactions/Edit.vue`
- ✅ Atualizado `IconSelector.vue` (suporte a Ionicons e emojis)
- ✅ Atualizado `CategoryForm.vue` (ícones das tabs)
- ✅ Atualizado `ThemeSelector.vue` (temas claro/escuro)

#### Abordagem Híbrida
- ✅ Implementada abordagem híbrida: Emojis permitidos apenas em categorias
- ✅ Adicionada seção "Emojis (Personalização)" no `IconSelector.vue`
- ✅ Regras atualizadas em `.cursor/rules/rules.mdc`
- ✅ Checklist atualizado

#### Correções de UI/UX
- ✅ Cards de estatísticas redimensionados e centralizados
- ✅ Ícones centralizados nos containers
- ✅ Nomes de ícones corrigidos (uso de versões `-outline`)
- ✅ Containers com tamanhos fixos (`w-14 h-14`)
- ✅ Adicionado `flex-shrink-0` para evitar compressão
- ✅ Cores dinâmicas aplicadas aos ícones

---

## 📊 Estatísticas

### Arquivos Criados/Modificados

#### Backend
- **Controllers**: 3 novos (GoalController, SettingsController, CommentController)
- **Services**: 1 novo (GoalService)
- **Policies**: 2 novos (GoalPolicy, CommentPolicy)
- **Models**: 2 novos (FinancialGoal, TransactionComment)
- **Form Requests**: 7 novos
- **Migrations**: 2 novas

#### Frontend
- **Componentes**: 10+ novos componentes Vue
- **Páginas**: 4 novas páginas (Goals) + 1 página (Settings)
- **Utilitários**: 1 novo (iconHelper.js)
- **Componentes atualizados**: 15+ componentes

### Linhas de Código
- **Backend**: ~2.500 linhas
- **Frontend**: ~3.000 linhas
- **Total**: ~5.500 linhas

---

---

## Fevereiro 2026

### Plano de Implementação – Sprints 1 a 3

#### Sprint 1: Sistema de Notificações (Completo)
- Backend: migration notifications, Model, NotificationService, NotificationController, NotificationPolicy, Events e Listeners (TransactionCreated, TransactionApproved, TransactionReviewRequested, CommentCreated, GoalUpcoming).
- Frontend: badge na navbar, NotificationDropdown.vue, Notifications/Index.vue e Show.vue; integração com eventos.

#### Sprint 2: Testes de Funcionalidade (Completo)
- **GoalControllerTest**, **GoalServiceTest**, **GoalAuthorizationTest** – metas (CRUD, contribuição, concluir, autorização).
- **SettingsControllerTest** – configurações (index, update geral/notificações/aprovação/tema, validação, guest).
- **CommentControllerTest** – comentários (store, update, destroy, autorização); **CommentPolicy** registrada em AppServiceProvider.
- **NotificationControllerTest** e **NotificationEventsTest** – listar, marcar como lida, contador, autorização; eventos notificam parceiro.

#### Sprint 3: Hardening e Melhorias (Completo)
- **Rate limiting**: throttle em rotas de transações (30/min) e notificações (60/min); limiters em AppServiceProvider.
- **Cache**: contador de notificações não lidas em cache 60s; invalidação em create/markAsRead/markAllAsRead.
- **UX**: loading states em Notifications/Index (marcar como lida / marcar todas); toast de erro.
- **Migration**: `add_under_review_status_to_transactions` compatível com SQLite (testes com DB em memória).

#### Outros
- **NotificationController**: adicionado trait AuthorizesRequests.
- Documentação: STATUS_IMPLEMENTACAO.md e CHANGELOG_IMPLEMENTACAO.md atualizados.

---

## 🔄 Próximas Implementações

### Prioridade Média
1. Testes de componentes Vue (opcional)
2. Acessibilidade e documentação adicional

### Prioridade Baixa
3. Performance e métricas de cobertura

---

**Última atualização**: Fevereiro 2026

