# Input

Campo de texto com rótulo acima e erro abaixo.

- Rótulo sempre visível; o placeholder só dá exemplo.
- **Valor em reais usa sempre o `CurrencyInput`:** os números entram pelos centavos (1, 12, 123 viram 0,01, 0,12, 1,23), com teclado numérico no celular. Nunca `type="number"`.
- Foco: borda `primary` e halo em `primary` e `primary-light`.
- Campo com erro: borda e mensagem em `error`. Contorno normal em `border-strong`.
- **No app hoje:** o contorno e a mensagem de erro são fracos nos temas claros.

Origem: `TextInput.vue`, `CurrencyInput.vue`, `InputLabel.vue`, `InputError.vue`.

## Exemplo

```html
<div class="demo panel" style="margin:12px;align-items:flex-start"><div class="field"><label for="a">Descrição *</label><input id="a" class="input-theme" placeholder="Ex.: Supermercado"></div><div class="field"><label for="b">Valor *</label><input id="b" class="input-theme is-focus" value="R$ 150,50"></div><div class="field"><label for="c">Data *</label><input id="c" class="input-theme" value="31/12/2026" aria-invalid="true" aria-describedby="e"><span id="e" class="err">A data não pode ser futura.</span></div></div>
```
