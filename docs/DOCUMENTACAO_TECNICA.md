# Documentação Técnica - Sistema Financeiro Colaborativo

## 📋 Índice

1. [Visão Geral do Sistema](#visão-geral-do-sistema)
2. [Regras de Negócio](#regras-de-negócio)
3. [Modelo de Dados](#modelo-de-dados)
4. [Arquitetura do Sistema](#arquitetura-do-sistema)
5. [Casos de Uso](#casos-de-uso)
6. [Fluxos de Trabalho](#fluxos-de-trabalho)
7. [APIs e Endpoints](#apis-e-endpoints)
8. [Segurança](#segurança)
9. [Testes](#testes)

## 🎯 Visão Geral do Sistema

### Objetivo Principal
Desenvolver um sistema financeiro web que permita a gestão colaborativa de finanças pessoais ou empresariais, com foco na transparência e facilidade de uso para duplas de usuários.

### Público-Alvo
- Casais que desejam controlar suas finanças conjuntas
- Sócios de pequenas empresas
- Famílias que compartilham despesas
- Qualquer dupla que precise de controle financeiro colaborativo

### Principais Benefícios
- **Transparência Total**: Todas as movimentações são visíveis para ambos os usuários
- **Controle Colaborativo**: Ambos podem inserir e gerenciar movimentações
- **Relatórios Detalhados**: Análise completa da situação financeira
- **Metas Financeiras**: Acompanhamento de objetivos financeiros
- **Histórico Completo**: Auditoria de todas as alterações

## 📋 Regras de Negócio

### 1. Gestão de Usuários

#### 1.1 Tipos de Usuário
- **Administrador**: Acesso total ao sistema, gestão de usuários, configurações
- **Usuário Principal**: Gestão completa das finanças, convite de usuários
- **Usuário Secundário**: Visualização e criação limitada de movimentações

#### 1.2 Convite de Usuários
- Apenas usuários principais podem convidar novos usuários
- Convites são enviados por email com link de ativação
- Convites expiram em 7 dias
- Usuário convidado deve aceitar os termos de uso

#### 1.3 Permissões
- **Usuário Principal**: CRUD completo em todas as funcionalidades
- **Usuário Secundário**: 
  - Visualização de todas as movimentações
  - Criação de movimentações (com notificação ao principal)
  - Edição apenas de suas próprias movimentações
  - Acesso a relatórios básicos

### 2. Movimentações Financeiras

#### 2.1 Tipos de Movimentação
- **Receita**: Entrada de dinheiro (salário, vendas, investimentos)
- **Despesa**: Saída de dinheiro (compras, contas, serviços)
- **Transferência**: Movimentação entre contas/carteiras
- **Investimento**: Aplicações financeiras (separadas do fluxo principal)

#### 2.2 Regras de Validação
- **Valor**: Obrigatório, maior que zero, máximo 2 casas decimais
- **Data**: Obrigatória, não pode ser futura (exceto investimentos)
- **Categoria**: Obrigatória, deve existir no sistema
- **Descrição**: Obrigatória para valores acima de R$ 100,00
- **Usuário**: Automático baseado no usuário logado

#### 2.3 Estados da Movimentação
- **Pendente**: Criada por usuário secundário, aguardando aprovação
- **Aprovada**: Movimentação confirmada e efetivada
- **Rejeitada**: Movimentação rejeitada pelo usuário principal
- **Cancelada**: Movimentação cancelada pelo criador

### 3. Categorias

#### 3.1 Estrutura Hierárquica
- **Categoria Pai**: Categorias principais (Ex: Alimentação, Transporte)
- **Categoria Filha**: Subcategorias (Ex: Supermercado, Restaurante)

#### 3.2 Categorias Padrão
```
Receitas:
├── Salário
├── Freelance
├── Investimentos
└── Outros

Despesas:
├── Alimentação
│   ├── Supermercado
│   ├── Restaurante
│   └── Delivery
├── Transporte
│   ├── Combustível
│   ├── Uber/Taxi
│   └── Manutenção
├── Moradia
│   ├── Aluguel/Financiamento
│   ├── Condomínio
│   └── Energia/Água
└── Outros
```

#### 3.3 Regras de Categoria
- Não é possível excluir categoria com movimentações associadas
- Categorias podem ser desativadas (soft delete)
- Usuários podem criar categorias personalizadas
- Categorias são compartilhadas entre usuários do sistema

### 4. Saldo e Fluxo de Caixa

#### 4.1 Cálculo de Saldo
- **Saldo Atual**: Soma de todas as receitas menos todas as despesas aprovadas
- **Saldo Pendente**: Inclui movimentações pendentes de aprovação
- **Saldo por Período**: Calculado por mês/ano específico

#### 4.2 Fluxo de Caixa
- Considera apenas movimentações efetivadas (aprovadas)
- Investimentos são separados do fluxo principal
- Transferências internas não afetam o saldo total
- Atualização em tempo real

### 5. Metas Financeiras

#### 5.1 Tipos de Meta
- **Meta de Economia**: Valor específico a ser economizado
- **Meta de Gastos**: Limite máximo de gastos por categoria/período
- **Meta de Receita**: Valor mínimo de receita por período

#### 5.2 Regras de Meta
- Metas são criadas apenas por usuário principal
- Progresso é calculado automaticamente
- Notificações quando meta é atingida ou em risco
- Metas podem ser mensais, anuais ou personalizadas

### 6. Relatórios e Análises

#### 6.1 Tipos de Relatório
- **Dashboard**: Visão geral com principais indicadores
- **Relatório Mensal**: Resumo detalhado do mês
- **Relatório Anual**: Análise completa do ano
- **Relatório por Categoria**: Gastos detalhados por categoria
- **Relatório de Metas**: Progresso das metas financeiras

#### 6.2 Filtros Disponíveis
- Período (data início/fim)
- Categoria específica
- Tipo de movimentação
- Usuário responsável
- Valor mínimo/máximo

## 🗄️ Modelo de Dados

### Entidades Principais

#### Users (Usuários)
```sql
- id (PK)
- name (string)
- email (string, unique)
- password (string, hashed)
- role (enum: admin, primary, secondary)
- status (enum: active, inactive, pending)
- invited_by (FK -> Users)
- email_verified_at (timestamp)
- created_at (timestamp)
- updated_at (timestamp)
```

#### Categories (Categorias)
```sql
- id (PK)
- name (string)
- description (text, nullable)
- type (enum: income, expense, transfer)
- parent_id (FK -> Categories, nullable)
- is_active (boolean)
- created_by (FK -> Users)
- created_at (timestamp)
- updated_at (timestamp)
```

#### Transactions (Movimentações)
```sql
- id (PK)
- amount (decimal)
- description (text)
- date (date)
- type (enum: income, expense, transfer, investment)
- category_id (FK -> Categories)
- user_id (FK -> Users)
- status (enum: pending, approved, rejected, cancelled)
- approved_by (FK -> Users, nullable)
- approved_at (timestamp, nullable)
- created_at (timestamp)
- updated_at (timestamp)
```

#### FinancialGoals (Metas Financeiras)
```sql
- id (PK)
- title (string)
- description (text, nullable)
- target_amount (decimal)
- current_amount (decimal)
- type (enum: savings, spending_limit, income_target)
- period_type (enum: monthly, yearly, custom)
- start_date (date)
- end_date (date)
- is_active (boolean)
- created_by (FK -> Users)
- created_at (timestamp)
- updated_at (timestamp)
```

#### AuditLogs (Logs de Auditoria)
```sql
- id (PK)
- user_id (FK -> Users)
- action (string)
- model_type (string)
- model_id (integer)
- old_values (json, nullable)
- new_values (json, nullable)
- ip_address (string)
- user_agent (text)
- created_at (timestamp)
```

## 🏗️ Arquitetura do Sistema

### Padrões Utilizados
- **MVC (Model-View-Controller)**: Arquitetura padrão do Laravel
- **Repository Pattern**: Para abstração de acesso a dados
- **Service Layer**: Para lógica de negócio complexa
- **Policy Pattern**: Para autorização e permissões
- **Observer Pattern**: Para eventos e notificações

### Estrutura de Pastas
```
app/
├── Http/
│   ├── Controllers/
│   │   ├── AuthController.php
│   │   ├── TransactionController.php
│   │   ├── CategoryController.php
│   │   ├── DashboardController.php
│   │   └── ReportController.php
│   ├── Middleware/
│   │   ├── CheckUserRole.php
│   │   └── AuditMiddleware.php
│   └── Requests/
│       ├── StoreTransactionRequest.php
│       └── UpdateTransactionRequest.php
├── Models/
│   ├── User.php
│   ├── Transaction.php
│   ├── Category.php
│   ├── FinancialGoal.php
│   └── AuditLog.php
├── Services/
│   ├── TransactionService.php
│   ├── ReportService.php
│   ├── NotificationService.php
│   └── AuditService.php
├── Policies/
│   ├── TransactionPolicy.php
│   ├── CategoryPolicy.php
│   └── FinancialGoalPolicy.php
└── Observers/
    ├── TransactionObserver.php
    └── UserObserver.php
```

## 📊 Casos de Uso

### UC01: Cadastrar Usuário
**Ator**: Sistema
**Pré-condições**: Usuário principal existe
**Fluxo Principal**:
1. Usuário principal acessa "Convidar Usuário"
2. Sistema solicita email do convidado
3. Sistema envia email com link de convite
4. Convidado clica no link
5. Sistema apresenta formulário de cadastro
6. Convidado preenche dados e aceita termos
7. Sistema cria usuário com status "pending"
8. Sistema notifica usuário principal

### UC02: Criar Movimentação Financeira
**Ator**: Usuário (Principal ou Secundário)
**Pré-condições**: Usuário autenticado
**Fluxo Principal**:
1. Usuário acessa "Nova Movimentação"
2. Sistema apresenta formulário
3. Usuário preenche dados obrigatórios
4. Sistema valida dados
5. Se usuário principal: Sistema salva como "aprovada"
6. Se usuário secundário: Sistema salva como "pendente"
7. Sistema notifica usuário principal (se pendente)
8. Sistema atualiza saldo (se aprovada)

### UC03: Aprovar Movimentação Pendente
**Ator**: Usuário Principal
**Pré-condições**: Existe movimentação pendente
**Fluxo Principal**:
1. Sistema notifica usuário principal
2. Usuário acessa lista de pendências
3. Usuário visualiza detalhes da movimentação
4. Usuário escolhe aprovar ou rejeitar
5. Sistema atualiza status da movimentação
6. Sistema notifica usuário que criou a movimentação
7. Sistema atualiza saldo (se aprovada)

### UC04: Visualizar Dashboard
**Ator**: Usuário Autenticado
**Pré-condições**: Usuário tem permissão
**Fluxo Principal**:
1. Usuário acessa dashboard
2. Sistema carrega dados do período atual
3. Sistema calcula indicadores principais
4. Sistema apresenta gráficos e resumos
5. Sistema mostra movimentações recentes
6. Sistema exibe progresso das metas

## 🔄 Fluxos de Trabalho

### Fluxo de Aprovação de Movimentações
```
Usuário Secundário cria movimentação → Status: Pendente → 
Notificação para Usuário Principal → Usuário Principal revisa → 
Aprova/Rejeita → Atualiza saldo (se aprovada) → 
Notifica usuário secundário → Movimentação efetivada
```

### Fluxo de Cálculo de Saldo
```
Movimentação criada/atualizada → Tipo de movimentação → 
Receita: Soma ao saldo / Despesa: Subtrai do saldo / 
Transferência: Não afeta saldo total → 
Atualiza dashboard → Recalcula indicadores
```

## 🔒 Segurança

### Autenticação
- Laravel Sanctum para API tokens
- Sessions para web interface
- Password hashing com bcrypt
- Email verification obrigatória

### Autorização
- Policies para controle granular de acesso
- Middleware para verificação de roles
- Rate limiting em APIs sensíveis
- CSRF protection em formulários

### Validação de Dados
- Form Requests para validação de entrada
- Sanitização de dados para prevenir XSS
- Validação de tipos e formatos
- Escape de dados na saída

### Auditoria
- Log de todas as ações críticas
- Rastreamento de alterações em dados
- IP e User Agent logging
- Retenção de logs por 2 anos

## 🧪 Testes

### Estratégia de Testes
- **Unit Tests**: Testes de modelos e services
- **Feature Tests**: Testes de funcionalidades completas
- **Integration Tests**: Testes de APIs e integrações
- **Browser Tests**: Testes de interface com Laravel Dusk

### Cobertura Mínima
- 80% de cobertura de código
- 100% de cobertura em regras de negócio críticas
- Testes de segurança obrigatórios
- Testes de performance para relatórios

### Cenários de Teste Críticos
- Criação e aprovação de movimentações
- Cálculo correto de saldos
- Validação de permissões
- Fluxo de convite de usuários
- Geração de relatórios

---

**Documento criado em**: 2024
**Versão**: 1.0
**Autor**: Sistema Financeiro Team
