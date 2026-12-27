# Toast

Confirma o resultado de uma ação no canto superior direito.

- Sempre por `window.showToast`, sem emoji.
- As quatro cores são iguais em todos os temas e aceitam texto branco.
- **No app hoje:** o texto branco fica entre 2,15:1 e 3,76:1.

Origem: `toast.js` e `toast.css`.

## Exemplo

```html
<div class="demo-stack"><div class="toast toast-success" role="status"><span>Transação criada com sucesso!</span><button aria-label="Fechar"><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button></div><div class="toast toast-error" role="status"><span>Erro ao salvar transação</span><button aria-label="Fechar"><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button></div><div class="toast toast-warning" role="status"><span>Saldo insuficiente</span><button aria-label="Fechar"><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button></div><div class="toast toast-info" role="status"><span>Transação pendente de aprovação</span><button aria-label="Fechar"><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button></div></div>
```
