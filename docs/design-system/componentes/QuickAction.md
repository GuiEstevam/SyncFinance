# QuickAction

Atalho da tela Início para criar transação ou meta.

- A cor fica só no ícone.
- Um botão só para transação: não repetir na tela uma escolha que o formulário já oferece.
- Em toda a interface, seta para baixo é dinheiro que entra; para cima, que sai.
- No celular, estes atalhos ficam dentro do "+" da BottomBar.

Origem: `DashboardQuickActions.vue`.

## Exemplo

```html
<div class="demo"><button class="quick-action-pill quick-action-pill-primary"><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 4v15M4 15l4 4 4-4M16 20V5M12 9l4-4 4 4"/></svg>Nova transação</button><button class="quick-action-pill quick-action-pill-info"><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 21V4h12l-2 4 2 4H5"/></svg>Nova meta</button></div>
```
