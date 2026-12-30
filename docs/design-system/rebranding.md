# Rebranding

O que foi decidido, o que mudou e o que falta.

## Decisões tomadas

- **Cor própria.** A marca é ameixa, `#6b2d5c` no claro e `#e0a8d0` no escuro. Nasce da mistura de rosa com azul e não se confunde com receita nem despesa.
- **Rosa e azul viram personalização.** Mudam botão, item ativo, link e foco. Fundo, texto e logo ficam iguais.
- **Cuidado com o roxo.** Ele lembra Nubank. Por isso a ameixa é escura e avermelhada; não clarear nem saturar.
- **Receita e despesa têm cor própria.** Despesa deixa de ser vermelho de erro.
- **Estilo.** Uma letra só, neutros quentes, linhas finas, cantos contidos e listas densas.
- **Símbolo das duas metades.** Sai o cofrinho. A mesma forma vira a linguagem dos gráficos.
- **Manrope no lugar da Figtree.**
- **Sem emoji em lugar nenhum.** Só ícones de linha, também nas categorias e metas criadas por alguém. Decidido em 26/12/2026; antes, a pessoa podia escolher emoji.
- **O app escolhe a cor da categoria e da meta.** Ícone colorido, sem seletor de cor nos formulários. Decidido em 26/12/2026; antes, a pessoa escolhia.

| Token | Claro | Escuro |
|---|---|---|
| `brand` | #6b2d5c | #e0a8d0 |
| `brand-fill` | #6b2d5c | #6b2d5c |
| `brand-tint` | #f3e6ef | #3a2634 |
| `background` | #f8f2f0 | #161013 |
| `surface` | #ffffff | #1e1619 |
| `text` | #2a2025 | #f4ebee |
| `income` | #0b7355 | #7fd0a8 |
| `expense` | #a83f1c | #f0a585 |
| `success` | #0b7355 | #7fd0a8 |
| `warning` | #8a5a00 | #f0c36a |
| `error` | #b3202e | #ff9d9d |
| `info` | #0b6e8a | #7cc8e0 |

## Contraste, antes e depois

Pior resultado entre todos os temas. O mínimo é 4,5:1.

| Par | Antes | Agora |
|---|---|---|
| Texto do botão principal | 1,8:1 | 6,0:1 |
| Texto do botão de excluir | 1,9:1 | 6,6:1 |
| Valor de receita | 1,5:1 | 5,2:1 |
| Valor de despesa | 1,9:1 | 5,5:1 |
| Texto secundário | 3,4:1 | 6,8:1 |
| Badge de sucesso | 1,3:1 | 4,9:1 |
| Badge de aviso | 1,3:1 | 5,0:1 |
| Texto branco no toast | 2,1:1 | 5,3:1 |

## O que falta levar para o app

A marca já está no código: paleta e esquema "marca", Manrope, logo e SVGs, telas, assinatura, frase de apoio e descrição do app. Falta:

| Mudança | Onde |
|---|---|
| Gráfico "Quem pagou", tela nova | Tela Início; precisa de dados por pessoa |
| Ícones nas 15 categorias padrão já gravadas | Rodar o seeder `CategorySeeder.php` de novo: troca os emojis das linhas com `user_id` vazio |

Quem já escolheu rosa ou azul continua com a sua escolha.

## Nome

Decidido em 27/12/2026: Juneta. O nome já está aplicado no app.

## Público e assinatura

Decidido em 27/12/2026: o Juneta é para casais e para qualquer dupla que divide as contas. A assinatura é "Duas metades, uma conta só."; "O combinado não sai caro." fica como frase de apoio.
