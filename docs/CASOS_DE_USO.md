# Casos de Uso - Sistema Financeiro Colaborativo

## 📋 Índice

1. [Casos de Uso de Autenticação](#casos-de-uso-de-autenticação)
2. [Casos de Uso de Gestão de Usuários](#casos-de-uso-de-gestão-de-usuários)
3. [Casos de Uso de Movimentações](#casos-de-uso-de-movimentações)
4. [Casos de Uso de Categorias](#casos-de-uso-de-categorias)
5. [Casos de Uso de Relatórios](#casos-de-uso-de-relatórios)
6. [Casos de Uso de Metas](#casos-de-uso-de-metas)
7. [Casos de Uso de Dashboard](#casos-de-uso-de-dashboard)

---

## 🔐 Casos de Uso de Autenticação

### UC001: Realizar Login
**Ator Principal**: Usuário
**Pré-condições**: Usuário possui conta cadastrada e ativa
**Fluxo Principal**:
1. Usuário acessa a página de login
2. Sistema apresenta formulário de login
3. Usuário informa email e senha
4. Sistema valida credenciais
5. Sistema autentica usuário
6. Sistema redireciona para dashboard
7. Sistema registra log de login

**Fluxos Alternativos**:
- **3a**: Credenciais inválidas
  - Sistema exibe mensagem de erro
  - Sistema incrementa contador de tentativas
  - Retorna ao passo 2
- **3b**: Conta bloqueada
  - Sistema exibe mensagem de conta bloqueada
  - Sistema informa tempo de desbloqueio
  - Caso de uso termina

**Pós-condições**: Usuário autenticado no sistema

---

### UC002: Realizar Logout
**Ator Principal**: Usuário Autenticado
**Pré-condições**: Usuário está logado
**Fluxo Principal**:
1. Usuário clica em "Sair"
2. Sistema confirma ação de logout
3. Sistema encerra sessão do usuário
4. Sistema redireciona para página de login
5. Sistema registra log de logout

**Pós-condições**: Usuário não autenticado, sessão encerrada

---

### UC003: Recuperar Senha
**Ator Principal**: Usuário
**Pré-condições**: Usuário possui conta cadastrada
**Fluxo Principal**:
1. Usuário acessa "Esqueci minha senha"
2. Sistema solicita email
3. Usuário informa email
4. Sistema valida email
5. Sistema envia email com link de recuperação
6. Usuário recebe email
7. Usuário clica no link
8. Sistema apresenta formulário de nova senha
9. Usuário informa nova senha
10. Sistema valida nova senha
11. Sistema atualiza senha
12. Sistema notifica sucesso

**Fluxos Alternativos**:
- **4a**: Email não encontrado
  - Sistema exibe mensagem de email não encontrado
  - Retorna ao passo 2

**Pós-condições**: Senha atualizada, usuário pode fazer login

---

## 👥 Casos de Uso de Gestão de Usuários

### UC004: Convidar Usuário Secundário
**Ator Principal**: Usuário Principal
**Pré-condições**: Usuário Principal está logado
**Fluxo Principal**:
1. Usuário Principal acessa "Convidar Usuário"
2. Sistema apresenta formulário de convite
3. Usuário Principal informa email do convidado
4. Sistema valida email
5. Sistema verifica se email já existe
6. Sistema cria convite
7. Sistema envia email de convite
8. Sistema notifica sucesso do convite

**Fluxos Alternativos**:
- **5a**: Email já cadastrado
  - Sistema exibe mensagem de email já existente
  - Retorna ao passo 3

**Pós-condições**: Convite enviado, convidado pode se cadastrar

---

### UC005: Aceitar Convite e Cadastrar
**Ator Principal**: Usuário Convidado
**Pré-condições**: Convite válido recebido por email
**Fluxo Principal**:
1. Usuário clica no link do convite
2. Sistema valida convite
3. Sistema apresenta formulário de cadastro
4. Usuário preenche dados pessoais
5. Usuário define senha
6. Usuário aceita termos de uso
7. Sistema valida dados
8. Sistema cria conta de usuário secundário
9. Sistema marca convite como aceito
10. Sistema notifica usuário principal
11. Sistema redireciona para login

**Fluxos Alternativos**:
- **2a**: Convite expirado
  - Sistema exibe mensagem de convite expirado
  - Caso de uso termina

**Pós-condições**: Usuário secundário cadastrado, pode fazer login

---

### UC006: Gerenciar Perfil de Usuário
**Ator Principal**: Usuário Autenticado
**Pré-condições**: Usuário está logado
**Fluxo Principal**:
1. Usuário acessa "Meu Perfil"
2. Sistema apresenta dados do usuário
3. Usuário edita informações desejadas
4. Sistema valida alterações
5. Sistema atualiza dados
6. Sistema notifica sucesso

**Fluxos Alternativos**:
- **4a**: Dados inválidos
  - Sistema exibe mensagens de erro
  - Retorna ao passo 3

**Pós-condições**: Dados do usuário atualizados

---

## 💰 Casos de Uso de Movimentações

### UC007: Criar Movimentação Financeira
**Ator Principal**: Usuário Autenticado
**Pré-condições**: Usuário está logado
**Fluxo Principal**:
1. Usuário acessa "Nova Movimentação"
2. Sistema apresenta formulário
3. Usuário seleciona tipo de movimentação
4. Usuário informa valor
5. Usuário seleciona categoria
6. Usuário informa data
7. Usuário informa descrição
8. Sistema valida dados
9. Sistema salva movimentação
10. Se usuário principal: Sistema marca como aprovada
11. Se usuário secundário: Sistema marca como pendente
12. Sistema notifica usuário principal (se pendente)
13. Sistema atualiza saldo (se aprovada)

**Fluxos Alternativos**:
- **8a**: Dados inválidos
  - Sistema exibe mensagens de erro
  - Retorna ao passo 3

**Pós-condições**: Movimentação criada, saldo atualizado (se aprovada)

---

### UC008: Aprovar Movimentação Pendente
**Ator Principal**: Usuário Principal
**Pré-condições**: Existe movimentação pendente
**Fluxo Principal**:
1. Sistema notifica usuário principal
2. Usuário acessa "Movimentações Pendentes"
3. Sistema lista movimentações pendentes
4. Usuário seleciona movimentação
5. Sistema apresenta detalhes
6. Usuário escolhe aprovar ou rejeitar
7. Sistema atualiza status
8. Sistema notifica usuário que criou
9. Sistema atualiza saldo (se aprovada)

**Fluxos Alternativos**:
- **6a**: Usuário rejeita
  - Sistema marca como rejeitada
  - Sistema notifica criador
  - Caso de uso termina

**Pós-condições**: Movimentação aprovada/rejeitada, saldo atualizado

---

### UC009: Editar Movimentação
**Ator Principal**: Usuário Autenticado
**Pré-condições**: Usuário tem permissão para editar
**Fluxo Principal**:
1. Usuário acessa lista de movimentações
2. Usuário seleciona movimentação
3. Sistema apresenta detalhes
4. Usuário clica em "Editar"
5. Sistema apresenta formulário preenchido
6. Usuário modifica dados desejados
7. Sistema valida alterações
8. Sistema atualiza movimentação
9. Sistema registra histórico de alteração
10. Sistema atualiza saldo

**Fluxos Alternativos**:
- **7a**: Dados inválidos
  - Sistema exibe mensagens de erro
  - Retorna ao passo 6

**Pós-condições**: Movimentação atualizada, saldo recalculado

---

### UC010: Excluir Movimentação
**Ator Principal**: Usuário Principal
**Pré-condições**: Movimentação existe e pode ser excluída
**Fluxo Principal**:
1. Usuário acessa detalhes da movimentação
2. Usuário clica em "Excluir"
3. Sistema solicita confirmação
4. Usuário confirma exclusão
5. Sistema verifica permissões
6. Sistema exclui movimentação (soft delete)
7. Sistema atualiza saldo
8. Sistema registra log de exclusão

**Fluxos Alternativos**:
- **4a**: Usuário cancela
  - Sistema retorna aos detalhes
  - Caso de uso termina

**Pós-condições**: Movimentação excluída, saldo atualizado

---

## 📂 Casos de Uso de Categorias

### UC011: Criar Categoria
**Ator Principal**: Usuário Principal
**Pré-condições**: Usuário Principal está logado
**Fluxo Principal**:
1. Usuário acessa "Gerenciar Categorias"
2. Usuário clica em "Nova Categoria"
3. Sistema apresenta formulário
4. Usuário informa nome da categoria
5. Usuário seleciona tipo (receita/despesa)
6. Usuário seleciona categoria pai (opcional)
7. Usuário informa descrição (opcional)
8. Sistema valida dados
9. Sistema salva categoria
10. Sistema notifica sucesso

**Fluxos Alternativos**:
- **8a**: Dados inválidos
  - Sistema exibe mensagens de erro
  - Retorna ao passo 4

**Pós-condições**: Nova categoria criada e disponível

---

### UC012: Editar Categoria
**Ator Principal**: Usuário Principal
**Pré-condições**: Categoria existe e pode ser editada
**Fluxo Principal**:
1. Usuário acessa lista de categorias
2. Usuário seleciona categoria
3. Usuário clica em "Editar"
4. Sistema apresenta formulário preenchido
5. Usuário modifica dados desejados
6. Sistema valida alterações
7. Sistema atualiza categoria
8. Sistema registra histórico
9. Sistema notifica sucesso

**Pós-condições**: Categoria atualizada

---

### UC013: Desativar Categoria
**Ator Principal**: Usuário Principal
**Pré-condições**: Categoria existe e não tem movimentações
**Fluxo Principal**:
1. Usuário acessa detalhes da categoria
2. Usuário clica em "Desativar"
3. Sistema solicita confirmação
4. Usuário confirma desativação
5. Sistema verifica se categoria pode ser desativada
6. Sistema marca categoria como inativa
7. Sistema notifica sucesso

**Fluxos Alternativos**:
- **5a**: Categoria tem movimentações
  - Sistema exibe mensagem de erro
  - Sistema sugere transferir movimentações
  - Caso de uso termina

**Pós-condições**: Categoria desativada

---

## 📊 Casos de Uso de Relatórios

### UC014: Gerar Relatório Mensal
**Ator Principal**: Usuário Autenticado
**Pré-condições**: Usuário tem permissão para relatórios
**Fluxo Principal**:
1. Usuário acessa "Relatórios"
2. Usuário seleciona "Relatório Mensal"
3. Sistema solicita mês e ano
4. Usuário informa período
5. Sistema valida período
6. Sistema calcula dados do período
7. Sistema gera relatório
8. Sistema apresenta relatório
9. Usuário pode exportar (PDF/Excel)

**Fluxos Alternativos**:
- **5a**: Período inválido
  - Sistema exibe mensagem de erro
  - Retorna ao passo 4

**Pós-condições**: Relatório gerado e disponível

---

### UC015: Gerar Relatório por Categoria
**Ator Principal**: Usuário Autenticado
**Pré-condições**: Usuário tem permissão para relatórios
**Fluxo Principal**:
1. Usuário acessa "Relatórios"
2. Usuário seleciona "Por Categoria"
3. Sistema solicita período
4. Usuário informa data início e fim
5. Usuário seleciona categorias (opcional)
6. Sistema valida filtros
7. Sistema calcula dados filtrados
8. Sistema gera relatório
9. Sistema apresenta relatório com gráficos

**Pós-condições**: Relatório por categoria gerado

---

### UC016: Exportar Relatório
**Ator Principal**: Usuário Autenticado
**Pré-condições**: Relatório foi gerado
**Fluxo Principal**:
1. Usuário visualiza relatório
2. Usuário clica em "Exportar"
3. Sistema apresenta opções de formato
4. Usuário seleciona formato (PDF/Excel)
5. Sistema gera arquivo
6. Sistema disponibiliza download
7. Usuário baixa arquivo

**Pós-condições**: Arquivo exportado e baixado

---

## 🎯 Casos de Uso de Metas

### UC017: Criar Meta Financeira
**Ator Principal**: Usuário Principal
**Pré-condições**: Usuário Principal está logado
**Fluxo Principal**:
1. Usuário acessa "Metas Financeiras"
2. Usuário clica em "Nova Meta"
3. Sistema apresenta formulário
4. Usuário informa título da meta
5. Usuário seleciona tipo de meta
6. Usuário informa valor alvo
7. Usuário define período
8. Usuário informa descrição (opcional)
9. Sistema valida dados
10. Sistema salva meta
11. Sistema inicia acompanhamento
12. Sistema notifica sucesso

**Pós-condições**: Meta criada e sendo acompanhada

---

### UC018: Acompanhar Progresso de Meta
**Ator Principal**: Usuário Autenticado
**Pré-condições**: Meta existe e está ativa
**Fluxo Principal**:
1. Usuário acessa "Metas Financeiras"
2. Sistema lista metas ativas
3. Usuário seleciona meta
4. Sistema apresenta progresso
5. Sistema mostra gráfico de evolução
6. Sistema exibe percentual atingido
7. Sistema mostra tempo restante

**Pós-condições**: Progresso da meta visualizado

---

### UC019: Editar Meta
**Ator Principal**: Usuário Principal
**Pré-condições**: Meta existe e pode ser editada
**Fluxo Principal**:
1. Usuário acessa detalhes da meta
2. Usuário clica em "Editar"
3. Sistema apresenta formulário preenchido
4. Usuário modifica dados desejados
5. Sistema valida alterações
6. Sistema atualiza meta
7. Sistema recalcula progresso
8. Sistema notifica sucesso

**Pós-condições**: Meta atualizada

---

## 📈 Casos de Uso de Dashboard

### UC020: Visualizar Dashboard
**Ator Principal**: Usuário Autenticado
**Pré-condições**: Usuário está logado
**Fluxo Principal**:
1. Usuário acessa dashboard
2. Sistema carrega dados do período atual
3. Sistema calcula indicadores principais
4. Sistema apresenta saldo atual
5. Sistema mostra receitas do mês
6. Sistema mostra despesas do mês
7. Sistema exibe gráfico de evolução
8. Sistema lista movimentações recentes
9. Sistema mostra progresso das metas
10. Sistema exibe alertas importantes

**Pós-condições**: Dashboard carregado com dados atualizados

---

### UC021: Filtrar Dashboard por Período
**Ator Principal**: Usuário Autenticado
**Pré-condições**: Dashboard está carregado
**Fluxo Principal**:
1. Usuário acessa filtros do dashboard
2. Usuário seleciona período desejado
3. Sistema valida período
4. Sistema recalcula dados
5. Sistema atualiza indicadores
6. Sistema atualiza gráficos
7. Sistema atualiza lista de movimentações

**Pós-condições**: Dashboard atualizado com dados do período

---

### UC022: Visualizar Alertas
**Ator Principal**: Usuário Autenticado
**Pré-condições**: Existem alertas ativos
**Fluxo Principal**:
1. Sistema detecta situação que gera alerta
2. Sistema cria alerta
3. Sistema notifica usuário
4. Usuário visualiza alerta no dashboard
5. Usuário pode marcar como lido
6. Usuário pode tomar ação necessária

**Pós-condições**: Alerta visualizado e tratado

---

## 🔍 Casos de Uso de Busca e Filtros

### UC023: Buscar Movimentações
**Ator Principal**: Usuário Autenticado
**Pré-condições**: Usuário está logado
**Fluxo Principal**:
1. Usuário acessa "Buscar Movimentações"
2. Sistema apresenta formulário de busca
3. Usuário informa critérios de busca
4. Sistema executa busca
5. Sistema apresenta resultados
6. Usuário pode refinar busca
7. Usuário pode exportar resultados

**Pós-condições**: Resultados de busca apresentados

---

### UC024: Filtrar por Categoria
**Ator Principal**: Usuário Autenticado
**Pré-condições**: Lista de movimentações está carregada
**Fluxo Principal**:
1. Usuário acessa filtros
2. Usuário seleciona categoria
3. Sistema aplica filtro
4. Sistema atualiza lista
5. Sistema atualiza contadores
6. Sistema atualiza gráficos

**Pós-condições**: Lista filtrada por categoria

---

**Documento criado em**: 2024
**Versão**: 1.0
**Status**: Aprovado
