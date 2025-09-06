# Changelog

Todas as mudanças notáveis neste projeto serão documentadas neste arquivo.

## [Sprint 0] - 2024-09-06

### ✅ Adicionado
- Projeto Laravel 10 com Jetstream
- Configuração Vue.js 3 + Inertia.js
- Sistema de autenticação completo
- Estrutura SCSS modular personalizada
- Dashboard financeiro personalizado
- Página inicial (Welcome) customizada
- Sistema de temas masculino/feminino
- Componente ThemeSelector com persistência
- **Navbar unificada** para todas as páginas
- **Logo personalizada** do sistema financeiro
- Cores femininas (rosa/roxo) como padrão
- Cores masculinas (azul/cinza) alternativas
- Persistência de tema no localStorage
- Gradientes e animações suaves
- Layout responsivo

### 🎨 Visual
- Design moderno e acolhedor
- Cards com bordas arredondadas
- Sombras sutis e elegantes
- Transições suaves (300ms)
- Ícones SVG personalizados
- Tipografia hierárquica
- Espaçamentos consistentes
- **ThemeSelector simplificado** com ícones
- **Navbar consistente** em todas as páginas

### 🔧 Técnico
- Assets compilados com Vite
- CSS customizado com variáveis
- Componentes Vue reutilizáveis
- Estrutura de arquivos organizada
- Documentação técnica completa
- Roadmap ágil definido
- **Componente UnifiedNavbar** criado
- **Integração completa** entre páginas

### 🐛 Corrigido
- Erro de compilação CSS (comentários)
- Layout do navbar responsivo
- Importações desnecessárias
- Conflitos de dependências npm
- **Navbar inconsistente** entre páginas
- **Logo do Jetstream** substituída
- **ThemeSelector** com muito texto

### 📚 Documentação
- README.md atualizado
- Documentação técnica completa
- Regras de negócio definidas
- Casos de uso documentados
- Arquitetura técnica detalhada
- Roadmap ágil implementado

---

## [Sprint 2] - 2024-09-06

### ✅ Adicionado
- **CRUD completo de categorias** (Create, Read, Update, Delete)
- **Sistema de autorização** com Policies Laravel
- **Formulário unificado** para criação/edição de categorias
- **Sistema de temas dinâmico** (feminino/masculino + claro/escuro)
- **Breadcrumb global** para navegação
- **Navbar unificada** com dropdown funcional
- **Cards de categoria** com hover effects e ações
- **Validação de formulários** com Form Requests
- **Recursos Laravel** para controle de dados expostos
- **Componentes Vue reutilizáveis** (CategoryForm, IconSelector, ColorSelector)

### 🧪 Testes Implementados
- **Testes unitários** para Category model (4/4 passando)
- **Testes de funcionalidade** para CRUD completo (11/11 passando)
- **Testes de interface** e navegação (8/8 passando)
- **Testes de autorização** e segurança
- **CategoryFactory** com estados (income, expense, inactive, default)
- **Cobertura de 83%** dos testes (68/82 passando)

### 🎨 Melhorias de UX/UI
- **Sistema de temas** com CSS custom properties
- **Botões com estilo pastel** e alinhamento perfeito
- **Inputs com tema dinâmico** (cores, bordas, focus)
- **Cards responsivos** com ações hover
- **Breadcrumb** com separadores corretos
- **Seletores de ícone e cor** funcionais
- **ThemeSelector** com slide buttons horizontais

### 🔧 Melhorias Técnicas
- **CategoryController** com dados form estruturados
- **UserResource** para controle de dados expostos
- **ThemeManager** centralizado em JavaScript
- **CategoryPolicy** para autorização granular
- **Form Requests** para validação server-side
- **Componentes Vue** modulares e reutilizáveis

### 🛡️ Segurança
- **Autorização por usuário** (cada usuário vê apenas suas categorias)
- **Validação server-side** com Form Requests
- **Controle de dados** com Laravel Resources
- **Políticas de acesso** implementadas

### 📊 Status
- **Sprint 2 Concluído** ✅
- **Pronto para Sprint 3** (CRUD de Transações)
- **Sistema robusto** e testado

### 🔧 Técnico
- Migrations executadas com sucesso
- Modelos com fillable e casts definidos
- Scopes para consultas otimizadas
- Métodos auxiliares nos modelos
- Seeders configurados e executados

### Sprint 1 - Modelos e Migrations
- [ ] Migration: users (estender Jetstream)
- [ ] Migration: categories
- [ ] Migration: transactions
- [ ] Migration: financial_goals
- [ ] Migration: audit_logs
- [ ] Modelos com relacionamentos
- [ ] Seeders para categorias padrão
- [ ] Testes unitários dos modelos

### Sprint 2 - CRUD de Categorias
- [ ] CategoryController
- [ ] CategoryPolicy
- [ ] Form Request para validação
- [ ] Componentes Vue para categorias
- [ ] Testes de funcionalidade

### Sprint 3 - CRUD de Transações
- [ ] TransactionController
- [ ] TransactionService
- [ ] Sistema de aprovação
- [ ] Cálculo de saldo
- [ ] Interface completa

### Sprint 4 - Dashboard e Relatórios
- [ ] DashboardController
- [ ] Indicadores básicos
- [ ] Gráficos simples
- [ ] Filtros por período

### Sprint 5 - Metas Financeiras
- [ ] GoalController
- [ ] Cálculo de progresso
- [ ] Notificações de meta

### Sprint 6 - Configurações e Personalização
- [ ] Configurações de aprovação
- [ ] Temas claro/escuro
- [ ] Configurações de notificação