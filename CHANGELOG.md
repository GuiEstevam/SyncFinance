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

## Próximas Versões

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