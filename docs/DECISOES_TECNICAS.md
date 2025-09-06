# Decisões Técnicas - Sistema Financeiro para Casais

## 🎯 **Contexto do Projeto**
- **Objetivo**: Sistema para casal gerenciar finanças pessoais conjuntas
- **Foco**: Transparência financeira e planejamento de objetivos futuros
- **Usuários**: 2 pessoas (casal), preparado para expansão futura
- **Uso**: Diário/semanal para registro, mensal para análise

## 🛠️ **Stack Tecnológico Definido**

### **Backend**
- **Framework**: Laravel 10.x
- **PHP**: 8.2.12 (XAMPP)
- **Banco de Dados**: MySQL
- **Autenticação**: Laravel Jetstream
- **Cache**: Redis (futuro)

### **Frontend**
- **Templates**: Blade + Inertia.js
- **JavaScript**: Vue.js 3
- **CSS**: SCSS com variáveis CSS
- **Build Tool**: Vite
- **UI Framework**: CSS customizado (sem Bootstrap/Tailwind)

### **Ferramentas de Desenvolvimento**
- **Ambiente**: XAMPP (local)
- **Versionamento**: Git
- **Testes**: PHPUnit + Laravel Dusk
- **Code Quality**: Laravel Pint + PHPStan
- **Deploy**: Futuro (quando hospedado)

## 🎨 **Decisões de Interface**

### **CSS: SCSS vs CSS Puro**
**Escolha: SCSS**

**Justificativa:**
- **Variáveis**: Facilita temas claro/escuro
- **Mixins**: Reutilização de código CSS
- **Aninhamento**: Estrutura mais organizada
- **Modularidade**: Arquivos separados por componente
- **Manutenibilidade**: Mais fácil de manter e refatorar

**Estrutura SCSS:**
```scss
scss/
├── abstracts/
│   ├── _variables.scss
│   ├── _mixins.scss
│   └── _functions.scss
├── base/
│   ├── _reset.scss
│   ├── _typography.scss
│   └── _base.scss
├── components/
│   ├── _buttons.scss
│   ├── _cards.scss
│   └── _forms.scss
├── layout/
│   ├── _header.scss
│   ├── _sidebar.scss
│   └── _footer.scss
├── pages/
│   ├── _dashboard.scss
│   ├── _transactions.scss
│   └── _reports.scss
└── themes/
    ├── _light.scss
    └── _dark.scss
```

### **Vue.js: Inertia vs Standalone**
**Escolha: Vue.js 3 com Inertia.js**

**Justificativa:**
- **Integração perfeita** com Laravel
- **SPA sem complexidade** de API
- **Server-side rendering** automático
- **Roteamento** integrado com Laravel
- **Estado compartilhado** entre frontend/backend
- **Curva de aprendizado** mais suave

## 🏗️ **Arquitetura Definida**

### **Padrões Laravel**
- **MVC + Service Layer**
- **Repository Pattern** para acesso a dados
- **Policy Pattern** para autorização
- **Observer Pattern** para eventos
- **Form Requests** para validação

### **Estrutura de Pastas**
```
app/
├── Http/Controllers/
│   ├── DashboardController.php
│   ├── TransactionController.php
│   ├── CategoryController.php
│   ├── GoalController.php
│   └── UserController.php
├── Services/
│   ├── TransactionService.php
│   ├── NotificationService.php
│   ├── FinancialCalculationService.php
│   └── GoalService.php
├── Models/
│   ├── User.php
│   ├── Transaction.php
│   ├── Category.php
│   └── FinancialGoal.php
├── Policies/
│   ├── TransactionPolicy.php
│   ├── CategoryPolicy.php
│   └── GoalPolicy.php
└── Observers/
    ├── TransactionObserver.php
    └── UserObserver.php
```

## 🔧 **Configurações Específicas**

### **Laravel Jetstream**
- **Stack**: Inertia + Vue
- **Features**: Login, registro, verificação de email, reset de senha
- **Teams**: Desabilitado (não precisamos)
- **API**: Habilitado para futuras integrações

### **Sistema de Aprovação Configurável**
- **Valores de aprovação**: Configuráveis pelo casal
- **Categorias**: Podem ter regras específicas
- **Notificações**: Automáticas baseadas em regras
- **Flexibilidade**: Evolui conforme a relação financeira

### **Temas e Personalização**
- **Modo claro/escuro**: Implementado com CSS variables
- **Cores suaves/pastéis**: Paleta definida
- **Animações**: Vue transitions + CSS animations
- **Responsividade**: Mobile-first approach

## 📊 **Funcionalidades Prioritárias**

### **MVP (Sprint 1-4)**
1. **Autenticação** (Jetstream)
2. **CRUD de Categorias**
3. **CRUD de Transações**
4. **Dashboard básico**
5. **Sistema de aprovação**

### **Funcionalidades Avançadas (Sprint 5-8)**
1. **Relatórios e gráficos**
2. **Metas financeiras**
3. **Notificações**
4. **Configurações de aprovação**
5. **Temas personalizados**

### **Funcionalidades Futuras**
1. **Integração com bancos**
2. **App mobile**
3. **IA para categorização**
4. **Backup automatizado**

## 🧪 **Estratégia de Testes**

### **Testes Unitários**
- **Models**: Relacionamentos e validações
- **Services**: Lógica de negócio
- **Policies**: Autorização
- **Cobertura mínima**: 80%

### **Testes de Funcionalidade**
- **Controllers**: Fluxos completos
- **Forms**: Validação e submissão
- **API**: Endpoints e respostas
- **Cobertura mínima**: 70%

### **Testes E2E (Futuro)**
- **Laravel Dusk**: Fluxos de usuário
- **Cenários críticos**: Login, criação de transação
- **Cobertura mínima**: 60%

## 🚀 **Próximos Passos**

### **Sprint 0: Setup (Hoje)**
1. Criar projeto Laravel
2. Instalar Jetstream
3. Configurar Vue.js + Inertia
4. Setup SCSS
5. Configurar testes

### **Sprint 1: Fundação (Próxima semana)**
1. Migrations e modelos
2. Seeders básicos
3. Autenticação funcionando
4. Testes básicos

---

**Documento criado em**: 2024
**Versão**: 1.0
**Status**: Aprovado para implementação
