# Button

Dispara uma ação; só um `btn-primary` por tela.

- O principal é uma pílula. Os outros têm canto `radius-md`: a forma também diz qual é a ação principal.
- Maiúscula só no início: "Nova transação".
- Perigo: excluir, sempre depois de um modal de confirmação.
- Durante o envio, desabilite e troque o texto para "Salvando...".
- Altura mínima de 44 px.

Origem: `PrimaryButton.vue`, `SecondaryButton.vue`, `DangerButton.vue`.

## Exemplo

```html
<div class="demo"><button class="btn-primary"><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>Nova transação</button><button class="btn-secondary">Cancelar</button><button class="btn-success">Aprovar</button><button class="btn-danger">Excluir</button><button class="btn-primary" disabled>Salvando...</button></div>
```
