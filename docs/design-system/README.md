# Juneta

Finanças a dois em um só lugar, para casais e para qualquer dupla que divide as contas. Uma pessoa lança, a outra aprova, e as duas acompanham saldo e metas.

A direção é **clareza a dois**: calma na entrada, precisão nos números.

O app ainda usa a marca antiga. O que falta levar para o código está em `rebranding.md`.

## Princípios

- **O número manda.** Cada tela tem um número principal, em `number-hero`. O resto apoia.
- **Duas metades.** O círculo de uma metade cheia e uma vazada é a assinatura: está no símbolo, em quem pagou o quê e nas metas.
- **Cor só para dizer algo.** Verde é entrada, terracota é saída, `primary` é ação. A única outra cor é a do ícone da categoria e da meta, e quem escolhe é o app.
- **Linha em vez de sombra.** `border` separa. Sombra só no que flutua.
- **Calma na entrada, densidade no trabalho.** A tela Início respira; listas e relatórios são compactos, para comparar.

## Marca

- **Símbolo:** duas metades de um círculo, levemente desencontradas. São duas pessoas entrando em sincronia.
- **Ícone do app:** o símbolo em branco sobre `brand-fill`, com 12 pontos em volta, um por mês do ano.
- **Tamanho pequeno:** abaixo de 48 px, use `favicon.svg`, sem os pontos.
- **Nome:** Juneta, uma palavra, só o J maiúsculo, em Manrope 700. Vem de Juno Moneta, a deusa romana do casamento, em cujo templo se cunhavam as moedas.
- **Cor:** ameixa (`brand`), o tom que nasce de rosa com azul. O logo não muda com a personalização.
- **Frase:** "Duas metades, uma conta só."
- **Frase de apoio:** "O combinado não sai caro.", para a aprovação entre as duas pessoas e para apresentar o app.
- **Público:** casais e qualquer dupla que divide as contas.
- Não incline, não alinhe as metades, não troque qual é a cheia. Deixe em volta um espaço igual a meia altura do símbolo.

## Voz

- Português do Brasil, direto e próximo. Trata as duas pessoas por "vocês": "Saldo de vocês". Sem parceiro, muda para "seu" e "suas".
- O botão diz a ação, com maiúscula só no início: "Nova transação", "Aprovar", "Solicitar revisão".
- Dinheiro é informação neutra: "Bia pagou 42%", nunca "Bia pagou menos".
- Valor em R$ 1.234,56, com + ou − na frente. Data curta em listas, "22 dez"; completa em formulários, 22/12/2026.
- Sem emoji: nem em textos, nem em avisos, nem como ícone.

## Cor

- `brand` identifica o produto e é fixa. `brand-fill` é a versão cheia, igual no claro e no escuro.
- `primary` é o destaque da interface e segue o esquema escolhido: ameixa, rosa ou azul. Uma ação preenchida com ela por tela.
- Fundo, texto e linhas são iguais nos três esquemas.
- `text` para saldo e conteúdo; `text-secondary` para rótulos e legendas.
- `income` e `expense` são iguais em qualquer esquema. Despesa comum não usa `error`.
- `pending`, `approved` e `rejected` são estados da transação.
- Contorno de campo e de botão secundário usa `border-strong`; `border` é só decorativa.
- `duo-rosa` e `duo-azul` só em ilustração, nunca em texto.
- Todo par de texto e fundo descrito aqui tem pelo menos 4,5:1 nos seis temas.

## Tipografia

- **Manrope** em tudo, de 400 a 700. Não há segunda fonte: a hierarquia vem de tamanho e peso.
- `number-hero` aparece uma vez por tela. Se tudo é grande, nada é.
- Todo valor usa algarismos tabulares.
- Sem maiúsculas corridas em botões e rótulos.

## Forma e espaço

- Cards em `radius-xl`; campos e botões secundários em `radius-md`.
- `radius-full` só no botão principal, nas etiquetas e na barra do celular.
- Base de 4 px. Interior de card: `space-4` no celular, `space-5` no desktop. Página limitada a `container`.
- Alvo de toque de pelo menos 40 px; botões, 44 px.
- Listas em um painel único com linhas finas, não em cards soltos.

## Movimento

- Curto e funcional: 120 ms no toque, 160 ms na mudança de cor.
- As metades podem se encaixar uma vez, ao abrir o gráfico. Nada se move sozinho depois disso.
- Com movimento reduzido no sistema, nada anima.

## Ícones

Ionicons 8, na versão `outline`, com a cor do texto ao lado. Nas prévias, os ícones de categoria são os do Ionicons; os demais são só referência de tamanho e peso.

- **Categorias padrão** usam sempre ícone, na cor da categoria e sem círculo de fundo.
- **Categorias criadas por alguém** mostram o ícone que a pessoa escolheu, também de linha.
- **Nunca emoji**, em nenhuma tela: categorias, metas, botões, avisos ou textos. O seletor não oferece e o servidor recusa.
- Sem ícone definido: `pricetag-outline` em categorias, `bookmark-outline` em metas.
- A lista completa está em `icones-das-categorias.md`.

## Limites deste sistema

- Componentes em HTML estático, a partir do Vue. Ficaram de fora: menu do desktop, modais, gráficos por categoria, seletor de ícone, comentários e notificações.
- A fonte incluída cobre o alfabeto latino, com os acentos do português.

## Arquivos desta pasta

- `rebranding.md`: decisões e a lista do que falta levar para o app.
- `tokens.css`: cores dos seis temas, espaços e raios, com os seletores que o app usa.
- `componentes.css` e `componentes/`: estilo, regras e exemplo de cada componente.
- `icones-das-categorias.md`: ícone de cada categoria padrão.
- `marca/`: logos em SVG, ícones do app em PNG, `favicon.ico` e a fonte.
- `previa.html`: tudo junto. Abra no navegador; aceita `?tema=azul-escuro`.
- `referencia-computador.png` e `referencia-celular.png`: a mesma prévia em imagem.

Os nomes, datas e valores dos exemplos são fictícios. Classes e nomes em inglês nas prévias são referência; no app, reaproveite o componente que já existe.

Manrope é distribuída sob a licença SIL Open Font License 1.1.
