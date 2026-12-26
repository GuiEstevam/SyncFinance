# GoalCard

Mostra o progresso de uma meta, com a parte cheia para o que já foi guardado.

- Mesma linguagem do SplitRing: cheio é o que existe, vazado é o que falta.
- A porcentagem aparece sempre em número.
- Meta concluída: anel todo cheio e a palavra "Concluída".

No app hoje: `resources/js/Pages/Goals`. Dados de exemplo.

## Exemplo

```html
<div class="demo-stack"><div class="panel goal"><svg viewBox="0 0 100 100" aria-hidden="true"><path class="half-solid" d="M84.84 81.55A47 47 0 1 1 47.90 3.05L47.90 20.07A30 30 0 1 0 71.72 70.69z"/><path class="half-hollow" d="M52.10 3.05A47 47 0 0 1 87.52 78.31L74.40 67.46A30 30 0 0 0 52.10 20.07z"/></svg><div><p class="panel-title">Viagem para a serra</p><p class="cap">R$ 3.200 de R$ 5.000 · até jun de 2027</p></div><strong class="num" style="font-size:20px;letter-spacing:-.015em">64%</strong></div></div>
```
