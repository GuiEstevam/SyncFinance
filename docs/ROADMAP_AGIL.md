# Roadmap Ágil - Sistema Financeiro para Casais

## 🎯 **Metodologia Ágil Adaptada**
- **Sprints**: 2-3 dias cada
- **Revisões**: A cada conversa
- **Retrospectivas**: Melhorias contínuas
- **Gerenciamento**: Autogerenciado (você + IA)

## 📋 **Status do Projeto**

### ✅ **Concluído**
- [x] Definição de requisitos
- [x] Escolha de tecnologias
- [x] Documentação técnica
- [x] Arquitetura definida
- [x] **Sprint 0: Setup do ambiente de desenvolvimento**
- [x] **Sprint 1: Estrutura de dados e modelos**
- [x] **Sprint 2: CRUD de Categorias**
- [x] **Sprint 3: CRUD de Transações** ✅ **CONCLUÍDO**
- [ ] Sprint 4: Dashboard e Relatórios
- [ ] Sprint 5: Metas Financeiras
- [ ] Sprint 6: Configurações e Personalização

---

## 🚀 **Sprints Detalhados**

### **Sprint 0: Setup e Fundação** ⏱️ *1-2 dias*
**Objetivo**: Configurar ambiente completo de desenvolvimento

#### **Tarefas**
- [ ] **0.1** Criar projeto Laravel
- [ ] **0.2** Instalar Laravel Jetstream
- [ ] **0.3** Configurar Vue.js + Inertia
- [ ] **0.4** Setup SCSS com estrutura modular
- [ ] **0.5** Configurar MySQL e migrations
- [ ] **0.6** Instalar ferramentas de qualidade
- [ ] **0.7** Configurar testes básicos
- [ ] **0.8** Documentar setup no README

#### **Entregáveis**
- ✅ Projeto Laravel funcionando
- ✅ Autenticação básica
- ✅ Vue.js configurado
- ✅ SCSS estruturado
- ✅ Banco de dados conectado

#### **Critérios de Aceitação**
- [ ] `php artisan serve` funciona
- [ ] Login/registro funcionando
- [ ] Vue.js renderizando componentes
- [ ] SCSS compilando
- [ ] Testes passando

---

### **Sprint 1: Modelos e Migrations** ⏱️ *2-3 dias*
**Objetivo**: Criar estrutura de dados e modelos

#### **Tarefas**
- [ ] **1.1** Migration: users (estender Jetstream)
- [ ] **1.2** Migration: categories
- [ ] **1.3** Migration: transactions
- [ ] **1.4** Migration: financial_goals
- [ ] **1.5** Migration: audit_logs
- [ ] **1.6** Model: Category com relacionamentos
- [ ] **1.7** Model: Transaction com relacionamentos
- [ ] **1.8** Model: FinancialGoal com relacionamentos
- [ ] **1.9** Seeders para categorias padrão
- [ ] **1.10** Testes unitários dos modelos

#### **Entregáveis**
- ✅ Estrutura de banco completa
- ✅ Modelos com relacionamentos
- ✅ Seeders funcionando
- ✅ Testes dos modelos

#### **Critérios de Aceitação**
- [ ] Migrations executam sem erro
- [ ] Relacionamentos funcionando
- [ ] Seeders criam dados iniciais
- [ ] Testes passando (>80% cobertura)

---

### **Sprint 2: CRUD de Categorias** ⏱️ *2-3 dias*
**Objetivo**: Sistema completo de categorias

#### **Tarefas**
- [ ] **2.1** CategoryController
- [ ] **2.2** CategoryPolicy
- [ ] **2.3** Form Request para validação
- [ ] **2.4** Rotas web e API
- [ ] **2.5** Componente Vue: CategoryList
- [ ] **2.6** Componente Vue: CategoryForm
- [ ] **2.7** Página: Gerenciar Categorias
- [ ] **2.8** Testes de funcionalidade
- [ ] **2.9** Testes de autorização

#### **Entregáveis**
- ✅ CRUD completo de categorias
- ✅ Interface Vue.js
- ✅ Validação e autorização
- ✅ Testes completos

#### **Critérios de Aceitação**
- [ ] Criar categoria funcionando
- [ ] Editar categoria funcionando
- [ ] Excluir categoria funcionando
- [ ] Validação funcionando
- [ ] Autorização funcionando
- [ ] Testes passando

---

### **Sprint 3: CRUD de Transações** ⏱️ *3-4 dias*
**Objetivo**: Sistema completo de movimentações financeiras

#### **Tarefas**
- [ ] **3.1** TransactionController
- [ ] **3.2** TransactionService
- [ ] **3.3** TransactionPolicy
- [ ] **3.4** Form Request para validação
- [ ] **3.5** Rotas web e API
- [ ] **3.6** Componente Vue: TransactionForm
- [ ] **3.7** Componente Vue: TransactionList
- [ ] **3.8** Sistema de aprovação básico
- [ ] **3.9** Cálculo de saldo
- [ ] **3.10** Testes de funcionalidade
- [ ] **3.11** Testes de serviço

#### **Entregáveis**
- ✅ CRUD completo de transações
- ✅ Sistema de aprovação
- ✅ Cálculo de saldo
- ✅ Interface completa
- ✅ Testes completos

#### **Critérios de Aceitação**
- [ ] Criar transação funcionando
- [ ] Aprovar/rejeitar funcionando
- [ ] Saldo calculando corretamente
- [ ] Validação funcionando
- [ ] Autorização funcionando
- [ ] Testes passando

---

### **Sprint 4: Dashboard e Relatórios** ⏱️ *3-4 dias*
**Objetivo**: Dashboard funcional com indicadores básicos

#### **Tarefas**
- [ ] **4.1** DashboardController
- [ ] **4.2** Service: DashboardService
- [ ] **4.3** Componente Vue: BalanceCard
- [ ] **4.4** Componente Vue: RecentTransactions
- [ ] **4.5** Componente Vue: MonthlyChart
- [ ] **4.6** Página: Dashboard principal
- [ ] **4.7** Cálculos de indicadores
- [ ] **4.8** Filtros por período
- [ ] **4.9** Testes de funcionalidade
- [ ] **4.10** Testes de performance

#### **Entregáveis**
- ✅ Dashboard funcional
- ✅ Indicadores básicos
- ✅ Gráficos simples
- ✅ Filtros funcionando
- ✅ Testes completos

#### **Critérios de Aceitação**
- [ ] Dashboard carrega em <2s
- [ ] Indicadores corretos
- [ ] Gráficos funcionando
- [ ] Filtros funcionando
- [ ] Testes passando

---

### **Sprint 5: Metas Financeiras** ⏱️ *2-3 dias*
**Objetivo**: Sistema de metas e objetivos

#### **Tarefas**
- [ ] **5.1** GoalController
- [ ] **5.2** GoalService
- [ ] **5.3** GoalPolicy
- [ ] **5.4** Componente Vue: GoalForm
- [ ] **5.5** Componente Vue: GoalProgress
- [ ] **5.6** Cálculo de progresso
- [ ] **5.7** Notificações de meta
- [ ] **5.8** Testes de funcionalidade

#### **Entregáveis**
- ✅ CRUD de metas
- ✅ Cálculo de progresso
- ✅ Notificações básicas
- ✅ Interface completa

#### **Critérios de Aceitação**
- [ ] Criar meta funcionando
- [ ] Progresso calculando
- [ ] Notificações funcionando
- [ ] Testes passando

---

### **Sprint 6: Configurações e Personalização** ⏱️ *2-3 dias*
**Objetivo**: Sistema de configurações personalizáveis

#### **Tarefas**
- [ ] **6.1** Configurações de aprovação
- [ ] **6.2** Temas claro/escuro
- [ ] **6.3** Configurações de notificação
- [ ] **6.4** Perfil de usuário
- [ ] **6.5** Testes de funcionalidade

#### **Entregáveis**
- ✅ Configurações funcionando
- ✅ Temas implementados
- ✅ Personalização completa

#### **Critérios de Aceitação**
- [ ] Configurações salvando
- [ ] Temas funcionando
- [ ] Notificações configuráveis
- [ ] Testes passando

---

## 📊 **Métricas de Progresso**

### **Cobertura de Testes**
- **Sprint 1**: >80% (modelos)
- **Sprint 2**: >80% (categorias)
- **Sprint 3**: >80% (transações)
- **Sprint 4**: >70% (dashboard)
- **Sprint 5**: >70% (metas)
- **Sprint 6**: >70% (configurações)

### **Performance**
- **Page Load**: <2s
- **API Response**: <500ms
- **Database Queries**: <100ms

### **Qualidade**
- **Code Style**: PSR-12
- **Static Analysis**: PHPStan level 5
- **Security**: Zero vulnerabilidades críticas

---

## 🔄 **Processo de Revisão**

### **A cada Sprint**
1. **Review**: Mostrar funcionalidades implementadas
2. **Demo**: Testar funcionalidades
3. **Retrospective**: O que funcionou bem? O que melhorar?
4. **Planning**: Próximo sprint

### **A cada Conversa**
1. **Status Update**: Progresso atual
2. **Blockers**: Problemas encontrados
3. **Decisions**: Decisões técnicas
4. **Next Steps**: Próximas tarefas

---

## 📝 **Log de Progresso**

### **Sprint 0** - *Data: 06/09/2024*
- **Status**: ✅ **CONCLUÍDO**
- **Progresso**: 8/8 tarefas (100%)
- **Blockers**: Nenhum
- **Decisões**: Tecnologias definidas, temas masculino/feminino implementados
- **Entregáveis**: Projeto Laravel funcionando, autenticação, Vue.js, SCSS, sistema de temas

### **Sprint 3** - *Data: 07/09/2024*
- **Status**: ✅ **CONCLUÍDO**
- **Progresso**: 11/11 tarefas (100%)
- **Blockers**: Nenhum
- **Decisões**: Sistema de aprovação implementado, cálculo de saldo corrigido, relacionamentos de parceiro funcionando
- **Entregáveis**: CRUD completo de transações, sistema de aprovação, cálculo de saldo, testes completos (36 testes passando)

---

**Roadmap criado em**: 2024
**Versão**: 1.0
**Próxima atualização**: A cada sprint
