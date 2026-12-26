# 📚 Índice da Documentação - Sistema Financeiro Colaborativo

## 🎯 Visão Geral

Este é um sistema financeiro desenvolvido em Laravel para gestão colaborativa de finanças pessoais ou empresariais, permitindo que duas pessoas trabalhem juntas no controle financeiro de forma organizada e transparente.

---

## 📋 Documentos Disponíveis

### 1. [README.md](./README.md)
**Visão geral do projeto**
- Objetivos e funcionalidades principais
- Stack tecnológico utilizado
- Instalação e configuração
- Estrutura do projeto
- Perfis de usuário
- Roadmap de desenvolvimento

### 2. [DOCUMENTACAO_TECNICA.md](./docs/DOCUMENTACAO_TECNICA.md)
**Especificações técnicas detalhadas**
- Visão geral do sistema
- Regras de negócio completas
- Modelo de dados
- Arquitetura do sistema
- Casos de uso detalhados
- Fluxos de trabalho
- APIs e endpoints
- Segurança e testes

### 3. [REGRAS_NEGOCIO.md](./docs/REGRAS_NEGOCIO.md)
**28 regras de negócio documentadas**
- Regras de usuários (RN001-RN004)
- Regras de movimentações (RN005-RN008)
- Regras de categorias (RN009-RN011)
- Regras de saldo e fluxo de caixa (RN012-RN014)
- Regras de metas financeiras (RN015-RN017)
- Regras de relatórios (RN018-RN020)
- Regras de segurança (RN021-RN023)
- Regras de auditoria (RN024-RN026)
- Regras de exceção (RN027-RN028)

### 4. [CASOS_DE_USO.md](./docs/CASOS_DE_USO.md)
**24 casos de uso detalhados**
- Casos de uso de autenticação (UC001-UC003)
- Casos de uso de gestão de usuários (UC004-UC006)
- Casos de uso de movimentações (UC007-UC010)
- Casos de uso de categorias (UC011-UC013)
- Casos de uso de relatórios (UC014-UC016)
- Casos de uso de metas (UC017-UC019)
- Casos de uso de dashboard (UC020-UC022)
- Casos de uso de busca e filtros (UC023-UC024)

### 5. [ARQUITETURA_TECNICA.md](./docs/ARQUITETURA_TECNICA.md)
**Arquitetura, padrões e tecnologias**
- Visão geral da arquitetura MVC + Service Layer
- Stack tecnológico completo
- Estrutura de diretórios detalhada
- Modelo de dados com diagramas ER
- Padrões arquiteturais (Repository, Service, Policy, Observer)
- APIs e endpoints
- Estratégias de segurança
- Otimizações de performance
- Deploy e infraestrutura

### 6. [MELHORIAS_CSS.md](./docs/MELHORIAS_CSS.md)
**Melhorias no Sistema CSS**
- Redução de 87% no uso de `!important` (168 → 21 ocorrências)
- Eliminação de estilos inline em componentes Vue
- Substituição de cores hardcoded por variáveis CSS
- Consolidação de código duplicado (badges, botões)
- Classes CSS criadas e organização melhorada
- Leitura dinâmica de variáveis CSS no themeManager

### 7. [ROADMAP.md](./docs/ROADMAP.md)
**Roadmap e próximos passos**
- Status atual da documentação
- Roadmap de desenvolvimento (3 fases)
- Cronograma estimado (13 semanas)
- Próximos passos imediatos
- Considerações importantes
- Métricas de sucesso

---

## 🚀 Como Usar Esta Documentação

### Para Desenvolvedores
1. **Comece pelo README.md** para entender o projeto
2. **Leia a DOCUMENTACAO_TECNICA.md** para especificações completas
3. **Consulte ARQUITETURA_TECNICA.md** para padrões e tecnologias
4. **Use REGRAS_NEGOCIO.md** como referência durante desenvolvimento
5. **Implemente seguindo CASOS_DE_USO.md** para funcionalidades
6. **Acompanhe o progresso com ROADMAP.md**

### Para Stakeholders
1. **README.md** - Visão geral e objetivos
2. **REGRAS_NEGOCIO.md** - Regras que o sistema deve seguir
3. **CASOS_DE_USO.md** - Como o sistema será usado
4. **ROADMAP.md** - Cronograma e entregas

### Para Testadores
1. **CASOS_DE_USO.md** - Cenários de teste
2. **REGRAS_NEGOCIO.md** - Validações necessárias
3. **ARQUITETURA_TECNICA.md** - Estratégias de teste

---

## 📊 Resumo do Sistema

### Funcionalidades Principais
- ✅ **Gestão de Usuários**: 3 tipos (Admin, Principal, Secundário)
- ✅ **Movimentações Financeiras**: Receitas, despesas, transferências, investimentos
- ✅ **Sistema de Aprovação**: Workflow para usuários secundários
- ✅ **Categorização**: Estrutura hierárquica de categorias
- ✅ **Relatórios**: Mensais, anuais, por categoria
- ✅ **Metas Financeiras**: Acompanhamento de objetivos
- ✅ **Dashboard**: Visão geral com indicadores
- ✅ **Auditoria**: Log completo de todas as ações

### Tecnologias Utilizadas
- **Backend**: Laravel 10.x + PHP 8.1+
- **Frontend**: Blade + Bootstrap 5 + Alpine.js
- **Banco**: MySQL 8.0+ + Redis
- **Autenticação**: Laravel Sanctum
- **Charts**: Chart.js
- **Deploy**: Docker + CI/CD

### Arquitetura
- **Padrão**: MVC + Service Layer
- **Padrões**: Repository, Policy, Observer
- **Segurança**: Autenticação, autorização, validação, auditoria
- **Performance**: Cache, otimização de queries, lazy loading

---

## 🎯 Próximos Passos

### Imediato (Esta Semana)
1. Configurar projeto Laravel
2. Setup do banco de dados
3. Implementar autenticação básica

### Curto Prazo (2-4 Semanas)
1. CRUD de movimentações
2. Sistema de aprovação
3. Dashboard básico

### Médio Prazo (1-2 Meses)
1. Relatórios avançados
2. Metas financeiras
3. Notificações por email

---

## 📞 Suporte

Para dúvidas sobre a documentação ou implementação:
- Consulte os documentos específicos
- Verifique o roadmap para cronograma
- Use as regras de negócio como referência

---

**Documentação criada em**: 2024
**Versão**: 1.0
**Status**: Completa e pronta para implementação
