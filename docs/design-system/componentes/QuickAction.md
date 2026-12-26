# QuickAction

Atalho da tela Início para criar receita, despesa ou meta.

- A cor fica só no ícone. Seta para baixo é dinheiro que entra; para cima, que sai.
- No celular, estes atalhos ficam dentro do "+" da BottomBar.

Origem: `DashboardQuickActions.vue`.

## Exemplo

```html
<div class="demo"><button class="quick-action-pill quick-action-pill-income"><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M6 13l6 6 6-6"/></svg>Nova receita</button><button class="quick-action-pill quick-action-pill-expense"><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 19V5M6 11l6-6 6 6"/></svg>Nova despesa</button><button class="quick-action-pill quick-action-pill-info"><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 21V4h12l-2 4 2 4H5"/></svg>Nova meta</button></div>
```
