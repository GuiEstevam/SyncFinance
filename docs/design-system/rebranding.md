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

Nada disto foi feito no código ainda.

| Mudança | Onde |
|---|---|
| Paleta nova e terceiro esquema, "marca", como padrão | `custom.css`, `themeManager.js` e a tela de escolha de tema |
| Fonte Manrope no lugar da Figtree | `tailwind.config.js`, `app.blade.php` |
| Logo novo e nome acessível, sem versões rosa e azul | `SyncFinanceLogo` em `Components`, `public/images/logo/` |
| Botões sem maiúsculas, pílula só no principal | classes `.btn-*` em `custom.css` |
| Painel único no lugar dos quatro cards de saldo | `DashboardStatsCards.vue` |
| Lista de transações em painel único | `TransactionListItem.vue` |
| Barra do celular com navegação | `DashboardBottomActionBar.vue` |
| Gráfico de quem pagou, tela nova | Tela Início; precisa de dados por pessoa |
| Ícone na cor da categoria, sem círculo | `CategoryIcon.vue` |
| Ícones nas 15 categorias padrão, para instalações novas | `CategorySeeder.php` |
| Ícones nas 15 categorias padrão já gravadas | `CategorySeeder.php`: rodar de novo troca os emojis das linhas com `user_id` vazio |
| "Dashboard" vira "Início" no menu, nos títulos e no caminho das páginas | Telas em `Pages` e `Layouts`; rotas e nomes de arquivo ficam |
| Tokens novos: `brand`, `brand-fill`, `brand-tint`, `border-strong` | `custom.css` |
| Cores dos toasts | `toast.css` |
| Etiqueta de estado da transação | `transactionStatus.js` |
| Receita e despesa em `income` e `expense`, em vez de `success` e `error` | `DashboardStatsCards.vue`, `DashboardQuickActions.vue`, `TransactionListItem.vue` |
| Contorno de campos em `border-strong` | `.input-theme` em `custom.css` |
| Cor da barra do navegador, ícones e favicon (vazio hoje) | `public/manifest.json`, `public/favicon.ico` |

Quem já escolheu rosa ou azul continua com a sua escolha.

## Nome

Decidido em 27/12/2026: Juneta. As telas ainda dizem SyncFinance, e documentos e comentários do código dizem GJ Finance Hub; a troca no app entra junto com o logo, na próxima etapa.

## Público e assinatura

Decidido em 27/12/2026: o Juneta é para casais e para qualquer dupla que divide as contas. A assinatura é "Duas metades, uma conta só."; "O combinado não sai caro." fica como frase de apoio.

## Próxima etapa

Levar para o código, nesta ordem: tokens e fonte; logo, favicon e ícones do app em PNG; botões e campos; Início e Transações; o resto das telas.
