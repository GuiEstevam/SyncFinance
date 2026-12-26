# 🧪 Guia de Testes - GJ Finance Hub

Este guia explica como configurar e usar os dados de teste do sistema.

---

## 🚀 Configuração Inicial

### 1. Executar Migrations

Primeiro, certifique-se de que todas as migrations foram executadas:

```bash
php artisan migrate
```

### 2. Executar Seeders

Execute o seeder principal que cria todos os dados de teste:

```bash
php artisan db:seed
```

Ou, se quiser resetar o banco e popular novamente:

```bash
php artisan migrate:fresh --seed
```

---

## 👥 Usuários de Teste

Após executar os seeders, você terá **3 usuários** disponíveis para teste:

### 1. João Silva (Parceiro 1)
- **Email**: `usuario1@teste.com`
- **Senha**: `password`
- **Parceiro**: Vinculado com Maria Santos
- **Limite de Auto-aprovação**: R$ 50,00

### 2. Maria Santos (Parceiro 2)
- **Email**: `usuario2@teste.com`
- **Senha**: `password`
- **Parceiro**: Vinculado com João Silva
- **Limite de Auto-aprovação**: R$ 100,00

### 3. Test User (Usuário Individual)
- **Email**: `test@example.com`
- **Senha**: `password`
- **Parceiro**: Nenhum (usuário individual)
- **Tema**: Feminino

---

## 📊 Dados Populados

### Categorias
- ✅ **5 categorias de Receitas**: Salário, Freelance, Investimentos, Vendas, Outros
- ✅ **10 categorias de Despesas**: Alimentação, Transporte, Moradia, Saúde, Educação, Lazer, Roupas, Tecnologia, Casa, Outros

### Transações
- ✅ **Transações para João e Maria**: Dados dos últimos 6 meses
  - Receitas mensais (salários)
  - Despesas variadas (supermercado, farmácia, restaurante, etc.)
  - Status variados (aprovadas, pendentes)
  - Aprovações entre parceiros

### Metas Financeiras

#### Para João Silva:
1. **Viagem para Europa** (Alta prioridade)
   - Meta: R$ 15.000,00
   - Atual: R$ 8.500,00 (56,7%)
   - Prazo: 3 meses
   - Status: Ativa

2. **Reserva de Emergência** (Média prioridade)
   - Meta: R$ 30.000,00
   - Atual: R$ 12.000,00 (40%)
   - Prazo: 12 meses
   - Status: Ativa

3. **Notebook Novo** (Baixa prioridade)
   - Meta: R$ 5.000,00
   - Atual: R$ 3.200,00 (64%)
   - Prazo: 6 meses
   - Status: Ativa

4. **Curso de Inglês** (Concluída)
   - Meta: R$ 2.000,00
   - Atual: R$ 2.000,00 (100%)
   - Status: Concluída

#### Para Maria Santos:
1. **Entrada da Casa Própria** (Alta prioridade)
   - Meta: R$ 50.000,00
   - Atual: R$ 18.000,00 (36%)
   - Prazo: 18 meses
   - Status: Ativa

2. **Carro Novo** (Média prioridade)
   - Meta: R$ 25.000,00
   - Atual: R$ 8.000,00 (32%)
   - Prazo: 8 meses
   - Status: Ativa

---

## 🧪 Cenários de Teste

### Teste 1: Login e Dashboard
1. Faça login com `usuario1@teste.com` / `password`
2. Verifique o dashboard com dados reais
3. Teste as abas (Cards e Transações)
4. Verifique os gráficos e indicadores

### Teste 2: Sistema de Parceiros
1. Faça login com João Silva
2. Vá em Configurações > Parceiros
3. Verifique que Maria Santos está vinculada
4. Crie uma transação e veja o fluxo de aprovação

### Teste 3: Transações
1. Liste todas as transações
2. Filtre por período, tipo, status
3. Crie uma nova transação
4. Teste aprovação/rejeição (se for parceiro)
5. Teste "Solicitar Revisão"

### Teste 4: Comentários
1. Abra uma transação
2. Adicione um comentário
3. Edite o comentário
4. Exclua o comentário

### Teste 5: Metas Financeiras
1. Liste todas as metas
2. Veja os detalhes de uma meta
3. Adicione uma contribuição
4. Crie uma nova meta
5. Edite uma meta existente
6. Marque uma meta como concluída

### Teste 6: Categorias
1. Liste todas as categorias
2. Crie uma nova categoria
3. Edite uma categoria
4. Desative/ative uma categoria

### Teste 7: Configurações
1. Acesse Configurações
2. Teste as abas: Geral, Notificações, Aprovação, Tema
3. Altere o tema (claro/escuro)
4. Altere o esquema de cores
5. Configure notificações
6. Configure auto-aprovação

---

## 🔄 Resetar Dados de Teste

Se precisar resetar os dados de teste:

```bash
php artisan migrate:fresh --seed
```

**⚠️ ATENÇÃO**: Isso apagará TODOS os dados do banco de dados!

---

## 📝 Seeders Individuais

Se quiser executar seeders específicos:

### Apenas Categorias
```bash
php artisan db:seed --class=CategorySeeder
```

### Apenas Usuários Parceiros
```bash
php artisan db:seed --class=PartnerSetupSeeder
```

### Apenas Transações de Dashboard
```bash
php artisan db:seed --class=DashboardTestDataSeeder
```

### Apenas Metas Financeiras
```bash
php artisan db:seed --class=GoalSeeder
```

### Transações Aleatórias (150 transações)
```bash
php artisan db:seed --class=TransactionSeeder
```

---

## 🐛 Troubleshooting

### Problema: Usuários não aparecem após seed
**Solução**: Verifique se as migrations foram executadas corretamente:
```bash
php artisan migrate:status
```

### Problema: Transações não aparecem
**Solução**: Execute o DashboardTestDataSeeder novamente:
```bash
php artisan db:seed --class=DashboardTestDataSeeder
```

### Problema: Metas não aparecem
**Solução**: Verifique se os usuários João e Maria existem:
```bash
php artisan tinker
>>> User::whereIn('name', ['João Silva', 'Maria Santos'])->get();
```

### Problema: Erro de foreign key
**Solução**: Execute as migrations em ordem:
```bash
php artisan migrate:fresh
php artisan db:seed
```

---

## 📚 Estrutura dos Seeders

### DatabaseSeeder
Seeder principal que executa todos os outros seeders em ordem:
1. CategorySeeder
2. PartnerSetupSeeder
3. DashboardTestDataSeeder
4. GoalSeeder

### CategorySeeder
Cria categorias padrão de receitas e despesas.

### PartnerSetupSeeder
Cria dois usuários parceiros (João e Maria) e os vincula.

### DashboardTestDataSeeder
Cria transações dos últimos 6 meses para João e Maria.

### GoalSeeder
Cria metas financeiras de exemplo para os usuários.

### TransactionSeeder
Cria 150 transações aleatórias para o primeiro usuário encontrado.

---

## ✅ Checklist de Teste

Use este checklist para garantir que tudo está funcionando:

- [ ] Login funciona com todos os usuários
- [ ] Dashboard exibe dados corretos
- [ ] Transações aparecem na listagem
- [ ] Filtros de transações funcionam
- [ ] Criação de transação funciona
- [ ] Aprovação de transação funciona (parceiros)
- [ ] Comentários funcionam
- [ ] Metas aparecem na listagem
- [ ] Criação de meta funciona
- [ ] Contribuições funcionam
- [ ] Categorias aparecem
- [ ] Criação de categoria funciona
- [ ] Configurações salvam corretamente
- [ ] Temas funcionam (claro/escuro)
- [ ] Esquemas de cores funcionam

---

**Última atualização**: 16 de Fevereiro de 2026
