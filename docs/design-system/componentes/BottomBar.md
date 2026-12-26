# BottomBar

Navegação do celular, em uma barra flutuante com o "+" no centro.

- O "+" abre nova transação e nova meta. Receita ou despesa se escolhe dentro do formulário.
- O item ativo usa `primary` no ícone e no texto.
- Só no celular. No desktop, a navegação continua no topo.

Hoje o app tem uma barra só de atalhos na tela Início (`DashboardBottomActionBar.vue`); esta também navega.

## Exemplo

```html
<nav class="dock" aria-label="Navegação principal"><a href="#" aria-current="page"><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 11l8-7 8 7v8a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1z"/></svg>Início</a><a href="#"><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6h11M9 12h11M9 18h11M4.500 6h.01M4.500 12h.01M4.500 18h.01"/></svg>Transações</a><a href="#" class="add" aria-label="Criar"><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg></a><a href="#"><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 21V4h12l-2 4 2 4H5"/></svg>Metas</a><a href="#"><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4h8l8 8-8 8-8-8z"/><path d="M8.500 8.500h.01"/></svg>Categorias</a></nav>
```
