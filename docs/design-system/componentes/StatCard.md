# StatCard

Resume o mês em um painel, com o saldo em destaque e três números de apoio.

- Só o saldo usa `number-hero`. Os outros usam `stat-value`.
- Saldo e projetado ficam em `text`. Só receita e despesa têm cor, sempre com sinal.
- O rótulo diz de quem é o número: "Seu saldo", "Saldo de vocês".
- No celular, o saldo ocupa a linha inteira e os outros três ficam abaixo.

Substitui os quatro cards de `DashboardStatsCards.vue`. Valores de exemplo.

## Exemplo

```html
<div class="panel stat-panel"><div><p class="cap">Saldo de vocês</p><p class="stat-hero num">R$ 4.280,50</p></div><div><p class="cap">Projetado</p><p class="stat-card-value num">R$ 3.915,20</p></div><div><p class="cap">Receitas</p><p class="stat-card-value num income">+R$ 9.700,00</p></div><div><p class="cap">Despesas</p><p class="stat-card-value num expense">−R$ 5.419,50</p></div></div>
```
