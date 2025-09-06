# Arquitetura Técnica - Sistema Financeiro Colaborativo

## 📋 Índice

1. [Visão Geral da Arquitetura](#visão-geral-da-arquitetura)
2. [Stack Tecnológico](#stack-tecnológico)
3. [Estrutura de Diretórios](#estrutura-de-diretórios)
4. [Modelo de Dados](#modelo-de-dados)
5. [Padrões Arquiteturais](#padrões-arquiteturais)
6. [APIs e Endpoints](#apis-e-endpoints)
7. [Segurança](#segurança)
8. [Performance](#performance)
9. [Deploy e Infraestrutura](#deploy-e-infraestrutura)

---

## 🏗️ Visão Geral da Arquitetura

### Arquitetura MVC + Service Layer
O sistema segue a arquitetura MVC (Model-View-Controller) do Laravel com uma camada adicional de serviços para lógica de negócio complexa.

```
┌─────────────────┐    ┌─────────────────┐    ┌─────────────────┐
│   Frontend      │    │   Backend       │    │   Database     │
│   (Blade + JS)  │◄──►│   (Laravel)     │◄──►│   (MySQL)      │
└─────────────────┘    └─────────────────┘    └─────────────────┘
                              │
                       ┌─────────────────┐
                       │   Services      │
                       │   Layer         │
                       └─────────────────┘
```

### Componentes Principais
- **Controllers**: Gerenciam requisições HTTP e respostas
- **Models**: Representam entidades do domínio e regras de negócio
- **Services**: Contêm lógica de negócio complexa
- **Policies**: Controlam autorização e permissões
- **Observers**: Reagem a eventos dos modelos
- **Middleware**: Interceptam requisições para validação/autenticação

---

## 🛠️ Stack Tecnológico

### Backend
- **Framework**: Laravel 10.x
- **PHP**: 8.1+
- **Autenticação**: Laravel Sanctum
- **Validação**: Laravel Form Requests
- **Cache**: Redis
- **Queue**: Redis/Database
- **Mail**: SMTP/SendGrid

### Frontend
- **Templates**: Blade Templates
- **CSS Framework**: Bootstrap 5
- **JavaScript**: Vanilla JS + Alpine.js
- **Charts**: Chart.js
- **Icons**: Font Awesome
- **Date Picker**: Flatpickr

### Banco de Dados
- **Primary**: MySQL 8.0+
- **Cache**: Redis
- **Search**: MySQL Full-Text Search
- **Backup**: Automated MySQL Dumps

### Ferramentas de Desenvolvimento
- **Package Manager**: Composer
- **Build Tool**: Laravel Mix/Vite
- **Testing**: PHPUnit + Laravel Dusk
- **Code Quality**: PHP CS Fixer + PHPStan
- **Version Control**: Git

---

## 📁 Estrutura de Diretórios

```
sistema-financeiro/
├── app/
│   ├── Console/
│   │   └── Commands/           # Comandos Artisan customizados
│   ├── Http/
│   │   ├── Controllers/        # Controllers da aplicação
│   │   │   ├── Api/           # Controllers para API
│   │   │   ├── Auth/          # Controllers de autenticação
│   │   │   ├── Dashboard/     # Controllers do dashboard
│   │   │   ├── Transaction/   # Controllers de movimentações
│   │   │   ├── Category/      # Controllers de categorias
│   │   │   ├── Report/        # Controllers de relatórios
│   │   │   └── User/          # Controllers de usuários
│   │   ├── Middleware/        # Middleware customizado
│   │   ├── Requests/          # Form Requests de validação
│   │   └── Resources/         # API Resources
│   ├── Models/                # Modelos Eloquent
│   ├── Policies/              # Policies de autorização
│   ├── Services/              # Camada de serviços
│   │   ├── TransactionService.php
│   │   ├── ReportService.php
│   │   ├── NotificationService.php
│   │   ├── AuditService.php
│   │   └── FinancialCalculationService.php
│   ├── Observers/             # Observers dos modelos
│   ├── Notifications/         # Notificações por email
│   ├── Events/                # Eventos customizados
│   └── Listeners/             # Listeners de eventos
├── bootstrap/
├── config/
├── database/
│   ├── migrations/            # Migrations do banco
│   ├── seeders/              # Seeders para dados iniciais
│   └── factories/            # Factories para testes
├── public/
│   ├── css/
│   ├── js/
│   └── images/
├── resources/
│   ├── views/                # Templates Blade
│   │   ├── auth/            # Views de autenticação
│   │   ├── dashboard/       # Views do dashboard
│   │   ├── transactions/    # Views de movimentações
│   │   ├── categories/      # Views de categorias
│   │   ├── reports/         # Views de relatórios
│   │   ├── users/           # Views de usuários
│   │   └── layouts/         # Layouts base
│   ├── js/                  # JavaScript da aplicação
│   ├── sass/                # Estilos SCSS
│   └── lang/                # Arquivos de tradução
├── routes/
│   ├── web.php              # Rotas web
│   ├── api.php              # Rotas API
│   └── channels.php         # Rotas de broadcasting
├── storage/
├── tests/
│   ├── Feature/             # Testes de funcionalidade
│   ├── Unit/                # Testes unitários
│   └── Browser/             # Testes de browser
└── docs/                    # Documentação do projeto
```

---

## 🗄️ Modelo de Dados

### Diagrama ER Simplificado

```
Users (1) ──┐
            ├── (N) Transactions
            ├── (N) Categories (created_by)
            ├── (N) FinancialGoals (created_by)
            └── (N) AuditLogs

Categories (1) ──┐
                 ├── (N) Transactions
                 └── (N) Categories (parent_id)

Transactions (N) ── (1) Users
Transactions (N) ── (1) Categories
```

### Tabelas Principais

#### users
```sql
CREATE TABLE users (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    email_verified_at TIMESTAMP NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'primary', 'secondary') NOT NULL DEFAULT 'secondary',
    status ENUM('active', 'inactive', 'pending') NOT NULL DEFAULT 'pending',
    invited_by BIGINT UNSIGNED NULL,Q
    last_login_at TIMESTAMP NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    
    FOREIGN KEY (invited_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_email (email),
    INDEX idx_role (role),
    INDEX idx_status (status)
);
```

#### categories
```sql
CREATE TABLE categories (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    description TEXT NULL,
    type ENUM('income', 'expense', 'transfer') NOT NULL,
    parent_id BIGINT UNSIGNED NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    is_default BOOLEAN NOT NULL DEFAULT FALSE,
    created_by BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    
    FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_type (type),
    INDEX idx_parent (parent_id),
    INDEX idx_active (is_active)
);
```

#### transactions
```sql
CREATE TABLE transactions (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    amount DECIMAL(15,2) NOT NULL,
    description TEXT NOT NULL,
    date DATE NOT NULL,
    type ENUM('income', 'expense', 'transfer', 'investment') NOT NULL,
    category_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    status ENUM('pending', 'approved', 'rejected', 'cancelled') NOT NULL DEFAULT 'pending',
    approved_by BIGINT UNSIGNED NULL,
    approved_at TIMESTAMP NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_date (date),
    INDEX idx_type (type),
    INDEX idx_status (status),
    INDEX idx_user_date (user_id, date),
    INDEX idx_category_date (category_id, date)
);
```

#### financial_goals
```sql
CREATE TABLE financial_goals (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    description TEXT NULL,
    target_amount DECIMAL(15,2) NOT NULL,
    current_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
    type ENUM('savings', 'spending_limit', 'income_target', 'investment') NOT NULL,
    period_type ENUM('monthly', 'yearly', 'custom') NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_by BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_active (is_active),
    INDEX idx_period (start_date, end_date),
    INDEX idx_type (type)
);
```

#### audit_logs
```sql
CREATE TABLE audit_logs (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    action VARCHAR(255) NOT NULL,
    model_type VARCHAR(255) NOT NULL,
    model_id BIGINT UNSIGNED NOT NULL,
    old_values JSON NULL,
    new_values JSON NULL,
    ip_address VARCHAR(45) NULL,
    user_agent TEXT NULL,
    created_at TIMESTAMP NULL,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user (user_id),
    INDEX idx_model (model_type, model_id),
    INDEX idx_action (action),
    INDEX idx_created (created_at)
);
```

---

## 🎯 Padrões Arquiteturais

### 1. Repository Pattern
```php
interface TransactionRepositoryInterface
{
    public function findByUser(User $user, array $filters = []);
    public function findByStatus(string $status);
    public function getMonthlySummary(User $user, int $year, int $month);
    public function getCategoryTotals(User $user, array $filters = []);
}

class TransactionRepository implements TransactionRepositoryInterface
{
    public function findByUser(User $user, array $filters = [])
    {
        $query = Transaction::where('user_id', $user->id);
        
        if (isset($filters['date_from'])) {
            $query->where('date', '>=', $filters['date_from']);
        }
        
        if (isset($filters['date_to'])) {
            $query->where('date', '<=', $filters['date_to']);
        }
        
        return $query->orderBy('date', 'desc')->get();
    }
}
```

### 2. Service Layer Pattern
```php
class TransactionService
{
    public function __construct(
        private TransactionRepositoryInterface $transactionRepository,
        private NotificationService $notificationService,
        private AuditService $auditService
    ) {}
    
    public function createTransaction(array $data, User $user): Transaction
    {
        // Validação de negócio
        $this->validateTransactionData($data);
        
        // Criação da transação
        $transaction = $this->transactionRepository->create($data);
        
        // Determinar status baseado no tipo de usuário
        $status = $user->isPrimary() ? 'approved' : 'pending';
        $transaction->update(['status' => $status]);
        
        // Notificações
        if ($status === 'pending') {
            $this->notificationService->notifyPendingTransaction($transaction);
        }
        
        // Auditoria
        $this->auditService->log('transaction.created', $transaction);
        
        return $transaction;
    }
}
```

### 3. Policy Pattern
```php
class TransactionPolicy
{
    public function view(User $user, Transaction $transaction): bool
    {
        return $user->canAccessTransaction($transaction);
    }
    
    public function update(User $user, Transaction $transaction): bool
    {
        if ($user->isAdmin() || $user->isPrimary()) {
            return true;
        }
        
        return $user->id === $transaction->user_id && 
               $transaction->status === 'pending';
    }
    
    public function delete(User $user, Transaction $transaction): bool
    {
        return $user->isAdmin() || $user->isPrimary();
    }
}
```

### 4. Observer Pattern
```php
class TransactionObserver
{
    public function created(Transaction $transaction): void
    {
        // Atualizar saldo se aprovada
        if ($transaction->status === 'approved') {
            $this->updateUserBalance($transaction);
        }
        
        // Log de auditoria
        AuditLog::create([
            'user_id' => $transaction->user_id,
            'action' => 'transaction.created',
            'model_type' => Transaction::class,
            'model_id' => $transaction->id,
            'new_values' => $transaction->toArray()
        ]);
    }
    
    public function updated(Transaction $transaction): void
    {
        // Recalcular saldo se status mudou
        if ($transaction->wasChanged('status')) {
            $this->recalculateUserBalance($transaction);
        }
    }
}
```

---

## 🌐 APIs e Endpoints

### Estrutura de Rotas

#### Web Routes (web.php)
```php
// Autenticação
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Dashboard
Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

// Movimentações
Route::resource('transactions', TransactionController::class);
Route::get('/transactions/pending', [TransactionController::class, 'pending'])->name('transactions.pending');
Route::post('/transactions/{transaction}/approve', [TransactionController::class, 'approve'])->name('transactions.approve');
Route::post('/transactions/{transaction}/reject', [TransactionController::class, 'reject'])->name('transactions.reject');

// Categorias
Route::resource('categories', CategoryController::class);

// Relatórios
Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
Route::get('/reports/monthly', [ReportController::class, 'monthly'])->name('reports.monthly');
Route::get('/reports/category', [ReportController::class, 'byCategory'])->name('reports.category');

// Usuários
Route::resource('users', UserController::class);
Route::post('/users/invite', [UserController::class, 'invite'])->name('users.invite');
```

#### API Routes (api.php)
```php
Route::middleware('auth:sanctum')->group(function () {
    // Dashboard API
    Route::get('/dashboard/summary', [Api\DashboardController::class, 'summary']);
    Route::get('/dashboard/charts', [Api\DashboardController::class, 'charts']);
    
    // Transactions API
    Route::apiResource('transactions', Api\TransactionController::class);
    Route::get('/transactions/pending', [Api\TransactionController::class, 'pending']);
    Route::post('/transactions/{transaction}/approve', [Api\TransactionController::class, 'approve']);
    
    // Categories API
    Route::apiResource('categories', Api\CategoryController::class);
    
    // Reports API
    Route::get('/reports/monthly', [Api\ReportController::class, 'monthly']);
    Route::get('/reports/category', [Api\ReportController::class, 'byCategory']);
    Route::get('/reports/export/{type}', [Api\ReportController::class, 'export']);
});
```

### Estrutura de Resposta da API

#### Sucesso
```json
{
    "success": true,
    "data": {
        "id": 1,
        "amount": 1500.00,
        "description": "Salário",
        "date": "2024-01-15",
        "type": "income",
        "category": {
            "id": 1,
            "name": "Salário"
        },
        "status": "approved"
    },
    "message": "Transação criada com sucesso"
}
```

#### Erro
```json
{
    "success": false,
    "message": "Dados inválidos",
    "errors": {
        "amount": ["O valor é obrigatório"],
        "category_id": ["A categoria é obrigatória"]
    }
}
```

---

## 🔒 Segurança

### Autenticação
```php
// Configuração Sanctum
'stateful' => explode(',', env('SANCTUM_STATEFUL_DOMAINS', sprintf(
    '%s%s',
    'localhost,localhost:3000,127.0.0.1,127.0.0.1:8000,::1',
    Sanctum::currentApplicationUrlWithPort()
))),

// Middleware de autenticação
Route::middleware(['auth:sanctum', 'verified'])->group(function () {
    // Rotas protegidas
});
```

### Autorização
```php
// Policies
class TransactionPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        if ($user->isAdmin()) {
            return true;
        }
    }
    
    public function view(User $user, Transaction $transaction): bool
    {
        return $user->canAccessTransaction($transaction);
    }
}

// Uso nas rotas
Route::get('/transactions/{transaction}', [TransactionController::class, 'show'])
    ->middleware('can:view,transaction');
```

### Validação de Dados
```php
class StoreTransactionRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'amount' => 'required|numeric|min:0.01|max:999999.99',
            'description' => 'required|string|min:5|max:500',
            'date' => 'required|date|before_or_equal:today',
            'type' => 'required|in:income,expense,transfer,investment',
            'category_id' => 'required|exists:categories,id',
        ];
    }
    
    public function messages(): array
    {
        return [
            'amount.required' => 'O valor é obrigatório',
            'amount.min' => 'O valor deve ser maior que zero',
            'description.required' => 'A descrição é obrigatória',
            'date.before_or_equal' => 'A data não pode ser futura',
        ];
    }
}
```

### Rate Limiting
```php
// Configuração de rate limiting
Route::middleware(['throttle:api'])->group(function () {
    Route::post('/transactions', [TransactionController::class, 'store']);
});

// Rate limiting customizado
Route::middleware(['throttle:5,1'])->group(function () {
    Route::post('/users/invite', [UserController::class, 'invite']);
});
```

---

## ⚡ Performance

### Cache Strategy
```php
// Cache de dados frequentes
class DashboardService
{
    public function getSummary(User $user): array
    {
        $cacheKey = "dashboard.summary.{$user->id}";
        
        return Cache::remember($cacheKey, 300, function () use ($user) {
            return [
                'balance' => $this->calculateBalance($user),
                'monthly_income' => $this->getMonthlyIncome($user),
                'monthly_expenses' => $this->getMonthlyExpenses($user),
                'pending_transactions' => $this->getPendingTransactions($user),
            ];
        });
    }
}
```

### Database Optimization
```php
// Eager Loading
$transactions = Transaction::with(['category', 'user'])
    ->where('user_id', $user->id)
    ->orderBy('date', 'desc')
    ->paginate(20);

// Query Optimization
$monthlyTotals = Transaction::selectRaw('
        DATE_FORMAT(date, "%Y-%m") as month,
        SUM(CASE WHEN type = "income" THEN amount ELSE 0 END) as income,
        SUM(CASE WHEN type = "expense" THEN amount ELSE 0 END) as expense
    ')
    ->where('user_id', $user->id)
    ->where('status', 'approved')
    ->groupBy('month')
    ->orderBy('month')
    ->get();
```

### Frontend Performance
```javascript
// Lazy loading de componentes
const ChartComponent = lazy(() => import('./ChartComponent'));

// Debounce para busca
const debouncedSearch = debounce((query) => {
    searchTransactions(query);
}, 300);

// Virtual scrolling para listas grandes
const VirtualizedList = ({ items }) => {
    const [visibleItems, setVisibleItems] = useState([]);
    // Implementação do virtual scrolling
};
```

---

## 🚀 Deploy e Infraestrutura

### Ambiente de Desenvolvimento
```yaml
# docker-compose.yml
version: '3.8'
services:
  app:
    build: .
    ports:
      - "8000:8000"
    volumes:
      - .:/var/www/html
    environment:
      - APP_ENV=local
      - DB_HOST=mysql
      - REDIS_HOST=redis
  
  mysql:
    image: mysql:8.0
    environment:
      MYSQL_ROOT_PASSWORD: root
      MYSQL_DATABASE: sistema_financeiro
    ports:
      - "3306:3306"
    volumes:
      - mysql_data:/var/lib/mysql
  
  redis:
    image: redis:alpine
    ports:
      - "6379:6379"

volumes:
  mysql_data:
```

### Ambiente de Produção
```yaml
# docker-compose.prod.yml
version: '3.8'
services:
  app:
    build:
      context: .
      dockerfile: Dockerfile.prod
    ports:
      - "80:8000"
    environment:
      - APP_ENV=production
      - DB_HOST=mysql
      - REDIS_HOST=redis
    depends_on:
      - mysql
      - redis
  
  mysql:
    image: mysql:8.0
    environment:
      MYSQL_ROOT_PASSWORD: ${DB_PASSWORD}
      MYSQL_DATABASE: ${DB_DATABASE}
    volumes:
      - mysql_data:/var/lib/mysql
    restart: unless-stopped
  
  redis:
    image: redis:alpine
    volumes:
      - redis_data:/data
    restart: unless-stopped

volumes:
  mysql_data:
  redis_data:
```

### CI/CD Pipeline
```yaml
# .github/workflows/deploy.yml
name: Deploy

on:
  push:
    branches: [main]

jobs:
  test:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v2
      - name: Setup PHP
        uses: shivammathur/setup-php@v2
        with:
          php-version: 8.1
      - name: Install dependencies
        run: composer install
      - name: Run tests
        run: php artisan test

  deploy:
    needs: test
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v2
      - name: Deploy to production
        run: |
          # Scripts de deploy
          docker-compose -f docker-compose.prod.yml up -d
          php artisan migrate --force
          php artisan config:cache
          php artisan route:cache
```

---

**Documento criado em**: 2024
**Versão**: 1.0
**Status**: Aprovado
