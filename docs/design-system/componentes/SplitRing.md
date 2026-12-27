# SplitRing

Mostra como um total se divide entre as duas pessoas; é a assinatura visual do SyncFinance.

- Metade cheia e metade vazada, como no símbolo. A diferença se vê sem depender de cor.
- Quem está usando o app é sempre a metade cheia, do lado esquerdo.
- Sempre com legenda, valor e porcentagem. Um por tela.
- Só para duas partes. Para categorias, use barras.
- Mostra a divisão sem julgar: nada de "deve" ou "pagou menos".

Componente novo: o app ainda não tem esta visão. Dados de exemplo.

## Exemplo

```html
<div class="demo-stack"><div class="panel halves"><div class="halves-ring"><svg viewBox="0 0 100 100" aria-hidden="true"><path class="half-solid" d="M70.78 92.16A47 47 0 1 1 47.90 3.05L47.90 15.06A35 35 0 1 0 64.99 81.63z"/><path class="half-hollow" d="M52.10 3.05A47 47 0 0 1 74.46 90.13L68.67 79.60A35 35 0 0 0 52.10 15.06z"/></svg><div class="halves-center"><p class="cap">Vocês gastaram</p><strong class="num" style="font-size:18px;line-height:26px;letter-spacing:-.015em">R$ 5.419,50</strong></div></div><div style="flex:1 1 240px"><p class="panel-title" style="margin-bottom:16px">Quem pagou este mês</p><ul class="halves-legend"><li><span class="key solid"></span><span>Ana</span><span class="num"><strong style="font-weight:600">R$ 3.143,31</strong> · 58%</span></li><li><span class="key"></span><span>Bia</span><span class="num"><strong style="font-weight:600">R$ 2.276,19</strong> · 42%</span></li></ul></div></div></div>
```
