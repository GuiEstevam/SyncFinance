# NIGHT LOG

- 26/12/2026, tarefa 1 (Segurança, dados do parceiro na listagem e no `comment_sync`): APROVADA, 1 ciclo de correção (faltava `auth.user.partner` na listagem). Feature: 174 testes, 14 falhas da linha de base.
  Pendência vista no código: o parceiro inteiro também sai em `DashboardController.php:82` (`auth.user.partner`; a tarefa 4 remove essa prop) e em `PartnerController.php:21` (`partner`).
- 26/12/2026, tarefa 2 (Segurança, validação da categoria da transação): APROVADA, 0 ciclos de correção. Quem não pode editar a transação agora recebe 403 antes da validação. Feature: 184 testes, 14 falhas da linha de base.
  Pendências: o modal de edição não lista a categoria inativa já usada (`EditTransactionModal.vue:265`, já era assim; o id segue no envio). A RN010.5 fala em categorias compartilhadas entre usuários; valeu a tarefa (só global ou própria), decisão sua.
- 26/12/2026, tarefa 3 (Segurança, vínculo de parceiro): APROVADA, 0 ciclos de correção. Limites por usuário: busca 10/min, vínculo 5/min. Feature: 197 testes, 14 falhas da linha de base. A concorrência real no MySQL não foi testada (o SQLite ignora `lockForUpdate`).
  Pendências em `PartnerSettings.vue`: não mostra `linkForm.errors`, o 429 do vínculo abre um modal cru e a busca não pede JSON (e-mail inexistente deve aparecer como "Erro de conexão"). Vínculos inconsistentes já gravados no banco não são corrigidos sozinhos.
- 26/12/2026, tarefa 4 (Bug, `auth.user` nas props globais): APROVADA, 0 ciclos de correção. Mesmo formato em todas as telas; fechou também o vazamento do parceiro no Dashboard. Feature: 206 testes, 14 falhas da linha de base.
  Contrato: `id`, `name`, `email`, `email_verified_at`, `profile_photo_path`, `profile_photo_url`, `theme_preference`, `two_factor_enabled`. Dashboard e Transações não recebem mais a prop `auth` própria. Continua aberto o vazamento em `PartnerController.php:21`.
  Verificar no navegador: navbar, formulário de Perfil e tela de 2FA.
- 26/12/2026, tarefa 5 (Bug, períodos nos dias 29 a 31): APROVADA, 0 ciclos de correção. Unit: 40 testes, todos passam. Feature: 206 testes, 14 falhas da linha de base.
  Pendência (já era assim): no gráfico mensal do Dashboard, com o período "Mês Anterior" ou personalizado, os rótulos seguem o período e os valores partem de hoje (`DashboardChartBuilder.php:20` e `:73`).
- 26/12/2026, tarefa 6 (Produção, páginas de erro): APROVADA, 1 ciclo de correção (gravação com erro aparecia como sucesso no Inertia). Gravação Inertia com erro volta à tela com `errors.http_error` e aviso; `app.js`, fora da lista, passou a exibir `flash.error`. Feature: 225 testes, 14 falhas da linha de base.
  Pendência: `with('error')` em `CategoryController.php:184` e `GoalController.php:181` mostra o erro junto de um "sucesso" da tela (o sucesso falso já existia).
  Verificar no navegador: página de erro nos temas e larguras, aviso de sessão expirada (Login inclusive) e gravação recusada com o modal aberto. `artisan down --render` não usa a página nova.
- 26/12/2026, tarefa 7 (Produção, configuração e isolamento de desenvolvimento): APROVADA, 0 ciclos de correção. Em produção, `db:seed` roda só o `CategorySeeder`. Entrou `lang/pt_BR.json`, fora da lista, para as frases do Fortify e do Jetstream. Feature: 231 testes, 14 falhas da linha de base.
  Você precisa pôr `APP_LOCALE=pt_BR` no seu `.env`; sem isso as traduções não valem.
  Pendências: `CategorySeeder` duplica as categorias se rodar duas vezes; `PRODUCTION_CHECKLIST.md:28` e `docs/LEVANTAMENTO_PROJETO.md:145` ficaram desatualizados; e-mails de senha e verificação seguem em inglês.
- 26/12/2026, tarefa 8 (Marca 1 de 4, base): APROVADA, 0 ciclos de correção. 6 blocos com 45 variáveis cada, 0 divergências de `tokens.css`. Build ok. Feature: 231 testes, 13 falhas da linha de base (`theme_css_variables_are_loaded` passou a passar).
  Para as próximas tarefas da marca: o `:root` de `tokens.css` (espaços, raios, `font-sans`) ainda não foi levado ao app; `SyncFinanceIcon.vue` usa o rosa no esquema `marca` até a troca de logo; `SyncFinanceLogo.vue:30` montaria um PNG `marca` que não existe (componente sem uso); `public/manifest.json` segue com cor e ícone antigos; `ThemeSettings.vue` ainda tem `blue-500` e `gray-*`.
  Pendências: `themeManager.js:16` e `:21` quebram se o navegador bloquear o localStorage (já era assim); falta o texto integral da OFL 1.1 em `resources/fonts/LICENSE.txt`.
  Verificar no navegador: seis temas, seletor de três opções no celular, toasts, fonte e abertura sem piscar.
- 26/12/2026, tarefa 9 (Marca 2 de 4, identidade): APROVADA, 0 ciclos de correção. Logo novo em todas as telas, 8 PNG do cofrinho removidos, "Dashboard" virou "Início" nos textos. Build ok. Feature: 231 testes, 13 falhas da linha de base.
  Pendências: no tema escuro, o título do topo da Welcome fica claro sobre fundo claro (`Pages/Welcome.vue:44`, já era assim); `ApplicationLogo`, `ApplicationMark` e `Components/Welcome.vue` não aparecem em tela nenhuma e podem sair.
  Verificar no navegador: logo em claro e escuro, navbar no celular, favicon e instalação do app.
- 26/12/2026, tarefa 10 (Marca 3 de 4, peças comuns): APROVADA, 1 ciclo de correção (rótulo e erro ilegíveis no escuro sobre cartões brancos). Etiquetas dos quatro status com contraste mínimo de 4,9:1 nos seis temas. Build ok. Feature: 232 testes, 13 falhas da linha de base.
  Fora da lista: os três modais/formulário que imprimiam o nome do ícone (`CreateTransactionModal`, `EditTransactionModal`, `CategoryForm`) e os cartões do Jetstream (`AuthenticationCard`, `FormSection`, `ActionSection`).
  Para a Marca 4: `PageContainer` (slot, sem props) e `PageHeader` (`title`, `subtitle`, `breadcrumbs: [{label, url?}]`, slot `actions`); `DashboardRecentTransactions.vue:82` não trata `under_review`; `ShowTransactionModal.vue:73` e `EditTransactionModal.vue:~339` têm cores próprias de status; o nome do autor em `TransactionListItem` usa `opacity-20`, quase ilegível.
  Pendências (já eram assim): textos fracos em `SectionTitle`, `ApiTokenManager.vue:150-207` e `text-green-600` nas telas de login.
  Verificar no navegador: botões, campos com erro e foco, seletor de ícones, toasts, login e perfil no escuro.
- 26/12/2026, tarefa 11 (Marca 4 de 4, Início e Transações): APROVADA, 1 ciclo de correção (espaço morto ao lado da Linha do tempo). Condições de Aprovar e Solicitar revisão, payloads e origem dos valores iguais aos de antes. `BottomBar.vue` é novo e substitui `DashboardBottomActionBar.vue`. Build ok. Feature: 232 testes, 13 falhas da linha de base.
  Fora do Início, o "+" abre Transações com `?create=income|expense`, e o modal abre sozinho.
  Pendência importante (já era assim): o Início passa ao `ShowTransactionModal` um objeto resumido (`DashboardTransactionPresenter.php:22-54`), sem `type`, `created_by` e, nas pendências, sem `status`. Aprovar não aparece ali, receita sai como "Despesa" e despesa com sinal duplicado.
  Pendências menores: contorno de foco cortado em `DashboardTimeline.vue:7`; a barra não tem "Nova meta", que o `BottomBar.md` pede.
  Verificar no navegador: 375, 768, 1280 e 1920 px em claro e escuro, barra e "+" com modal e toast, área segura em aparelho real.
- 26/12/2026, tarefa 12 (Teste, suíte verde): APROVADA, 1 ciclo de correção (dois testes passavam com o menu ou o botão quebrados). Unit: 40 testes; Feature: 232 testes; 0 falhas. 7 pulados por recurso desligado: tokens de API (3), verificação de e-mail (3) e o caso inverso do cadastro (1).
  Problemas de produto achados, não corrigidos: categoria desativada some da listagem e só volta pela URL (`CategoryController.php:32`); dá para mudar o tipo de uma categoria que já tem transações (`UpdateCategoryRequest.php:26`); a prop `form` de `CategoryController.php:75` não é usada pela tela.

## Parecer final (26/12/2026): APROVADO
- 12 tarefas concluídas, 0 bloqueadas. Ciclos de correção: 1 nas tarefas 1, 6, 10, 11 e 12; 0 nas demais.
- Unit: 40 testes; Feature: 232 testes; 0 falhas, 7 pulados com motivo. Build passa. Pint: os 35 arquivos PHP alterados passam; no projeto, 49 fora do padrão (eram 85).
- Migrations sem mudança, `.env` não versionado, nenhum segredo nos commits. Sem push nem merge.

### Problemas abertos, por gravidade
1. **Busca de parceiro quebrada (já era assim).** `PartnerSettings.vue:46` lê a tag `csrf-token`, que não existe em `app.blade.php`. A busca cai sempre em "Erro de conexão", e sem ela não há como vincular pela tela.
2. **Detalhe da transação no Início (já era assim).** O modal recebe um objeto resumido (`DashboardTransactionPresenter.php:22-54`): receita aparece como despesa e a categoria some. Aprovar não aparece nas pendências, mas pode aparecer nas recentes, até na própria transação (o servidor recusa). Corrige a nota da tarefa 11.
3. **Dados do parceiro em `PartnerController.php:21` (já era assim).** A tela de parceiro ainda recebe e-mail, orçamento e preferências dele.
4. **Avisos (desta branch).** O 429 do vínculo abre um modal cru (`AppServiceProvider.php:56`); gravação recusada mostra dois avisos, o específico e o genérico da tela; e o `<dialog>` pode cobrir o aviso (`Modal.vue:33`), a conferir.

### Conferir no navegador, em ordem
1. Buscar e vincular parceiro.
2. Gravação recusada e sessão expirada com um modal aberto.
3. Início: detalhe de uma transação recente e de uma pendência.
4. Transações: criar, editar (com categoria inativa), aprovar e pedir revisão.
5. Navbar, Perfil e 2FA, também no escuro.
6. 375, 768, 1280 e 1920 px nos seis temas; barra e "+" em celular real.
7. Páginas de erro, logo, favicon, instalação do app e fonte.

## Correções após o parecer (26/12/2026): APROVADO pelo QA
Resolvidos os quatro problemas abertos acima e as pendências menores. Testes novos em `tests/Feature/NightShiftFollowUpTest.php`.
- Parceiro: a busca funciona e explica o erro; a tela recebe só id, nome e foto do parceiro; o 429 do vínculo vira aviso.
- Início: o detalhe usa a prop `transactionDetails`, com a transação completa, e permite editar. O gráfico mensal segue o mês escolhido.
- Avisos: um só por gravação recusada, e sempre acima dos modais (`toast.js` e `Modal.vue`, conferido no Edge fora do app).
- Categorias: as próprias desativadas ficam na lista; o tipo trava quando há transações; excluir uma em uso não mostra mais "sucesso"; os botões do detalhe voltaram a aparecer (a tela lia `user_id`, que não chega). O `CategorySeeder` não duplica.
- Também: e-mails de senha e verificação em português, "Nova meta" na barra, textos ilegíveis no escuro e tema sem localStorage.

Continuam abertos: RN010.5 (decisão sua), texto integral da OFL, `ApplicationLogo`, `ApplicationMark` e `Components/Welcome.vue` sem uso, vínculos inconsistentes já gravados e concorrência no MySQL não testada.

# Noite 2

- 27/12/2026, noite 2, tarefa 1 (Bug, metas, contribuições e avisos): APROVADA, 0 ciclos de correção. Unit: 42 testes; Feature: 264 testes, 7 pulados, 0 falhas. Build ok; `app.js` com 1.083,53 kB (gzip 302,82 kB), base para a tarefa 14.
  Decisão: "uma única vez" vale por conclusão; meta reaberta com alvo maior e atingida de novo gera outro `goal_achieved`. A trava real no MySQL não foi testada (o SQLite ignora `lockForUpdate`). Verificar no navegador: aviso de meta sem link no sino, na lista e no detalhe.
- 27/12/2026, noite 2, tarefa 2 (Bug, ações simultâneas em transações): APROVADA, 0 ciclos de correção. Unit: 42 testes; Feature: 276 testes, 7 pulados, 0 falhas. Fora da lista, `TransactionVisibilityTest.php` passou a informar quem edita. A trava real no MySQL não foi testada.
  Pendências (já eram assim): se quem criou edita a pendente com a tela do parceiro aberta, a aprovação vale para dados que o parceiro não viu (exige enviar a versão pelo front); duas edições do mesmo dono, vale a última; após a recusa, o `ShowTransactionModal` segue com os dados antigos.
  Para a tarefa 15: `Transaction::scopePendingApproval` não tem uso e `needsApproval()` só é usado por `TestSprint1`.
- 27/12/2026, noite 2, tarefa 3 (Bug, excluir conta com dados): APROVADA, 0 ciclos de correção. O erro 500 foi confirmado em teste e corrigido. Unit: 42 testes; Feature: 280 testes, 7 pulados, 0 falhas.
  Categoria de quem sai usada em transação do parceiro passa a ser do parceiro (não vira global), e a transação fica intacta. **Única perda do lado do parceiro:** os comentários que ele fez nas transações de quem sai somem com elas; preservar exigiria migration.
  Pendências: transação do parceiro gravada no instante da exclusão ainda pode dar 500, sem perda de dado (`DeleteUser.php:66`, falta trava na consulta); o teste de reversão não prova o caso das sessões (`DeleteAccountTest.php:165`); aviso antigo do parceiro pode apontar para transação apagada (não verificado).
- 27/12/2026, noite 2, tarefa 4 (Bug, filtros da URL): APROVADA, 1 ciclo de correção (o campo de data de Transações era apagado durante a digitação). Unit: 42 testes; Feature: 289 testes, 7 pulados, 0 falhas. Fora da lista: novo `app/Support/QueryFilters.php` e `NotificationService.php`.
  Em Transações, com a data final antes da inicial, os campos continuam preenchidos e a lista aparece sem filtro de data. Pendências em `TransactionFilters.vue`: avisar que o intervalo não foi aplicado e pôr `max="9999-12-31"` nas datas. Os links de paginação de Notificações não levam `filter` nem `per_page` (já era assim).
  Verificar no navegador: digitar as datas à mão em Transações.
- 27/12/2026, noite 2, tarefa 5 (Segurança, cabeçalhos e limites): APROVADA, 1 ciclo de correção (a volta do tema após erro usava valor velho). Unit: 42 testes; Feature: 305 testes, 7 pulados, 0 falhas. Build ok.
  Limites por usuário, por minuto e por área: comentários, metas e categorias 30; configurações 60. Fora da lista: `ThemeSettings.vue` desfaz o tema quando a gravação é recusada, e o cabeçalho `X-Powered-By` é removido (sem teste).
  Para a produção: sem `trustProxies`, o HSTS não sai se o HTTPS terminar em um proxy; arquivos estáticos não recebem os cabeçalhos (configurar no servidor web).
  Verificar no navegador: aviso ao exceder o limite e troca de tema em Configurações e na navbar.
- 27/12/2026, noite 2, tarefa 6 (Performance, Início e Metas): APROVADA, 0 ciclos de correção. Unit: 42 testes; Feature: 309 testes, 7 pulados, 0 falhas.
  Consultas (1 meta e dados base -> 8 metas e 6x as transações): Início, antes 216 -> 218, depois 81 -> 81; Metas, antes 5 -> 12, depois 5 -> 5. Os números são da medição do backend-dev; o QA confirmou por teste que não crescem.
  Removidas `comparison.current`, `comparison.previous`, `dashboard.month`, `dashboard.year` e `dashboard.month_name`, que nada lia.
  Pendências: nenhuma tela lê `comparison.variations` nem `stats` (`Dashboard.vue:28` e `:41`); as 81 consultas do Início vêm na maior parte dos gráficos (`DashboardChartBuilder`, uma por mês e tipo).
- 27/12/2026, noite 2, tarefa 7 (UI/UX, peças comuns): APROVADA, 1 ciclo de correção (o foco não voltava ao botão de origem em modais encadeados). Unit: 42 testes; Feature: 309 testes, 7 pulados, 0 falhas. Build ok. Menor contraste de texto calculado: 5,03:1.
  Contrato para as tarefas 8 a 13: `Modal` entrega `titleId` no slot (`<Modal v-slot="{ titleId }">` com `<h2 :id="titleId">`; em componente filho, `inject(MODAL_TITLE_ID, fallback)` importado de `Modal.vue`); sem isso o modal fica sem nome. `DialogModal` e `ConfirmationModal` já põem o slot `title` em um `h2`. `Tabs`: `tabs` (`{id, label, icon?, component?}`), `v-model` opcional, `defaultTab`, `label`, evento `tab-change`, slot com `activeTab` e `activeTabContent`. `Dropdown`: gatilho focável no slot `trigger`.
  Para a tarefa 8: `GoalCard.vue:77` é um `div` clicável, sem acesso por teclado; `ShowGoalModal.vue:272-438` ainda usa cinzas fixos.
  Verificar no navegador: teclado e foco nos modais, menus da navbar, 375 px e os seis temas.
- 27/12/2026, noite 2, tarefa 8 (UI/UX, Metas): APROVADA, 1 ciclo de correção (o card tinha perdido "Faltam R$ X" e a porcentagem errava por arredondamento). Unit: 42 testes; Feature: 309 testes, 7 pulados, 0 falhas. Build ok. Menor contraste calculado: 4,89:1.
  Fora da lista: `ContributionForm.vue`, novo `utils/goalStatus.js` e, só no cálculo da porcentagem, `DashboardGoals.vue`. Previsão aparece só em meta ativa; aviso de prazo, em ativa e pausada.
  Pendências (já eram assim): no Início, o Editar do detalhe da meta não faz nada (`Dashboard.vue` não escuta `@edit`) e o detalhe não se atualiza após contribuir; meta pausada não pode ser reativada pela tela, porque só as ativas têm Editar e Excluir.
  Verificar no navegador: 375, 1280 e 1920 px nos seis temas; abrir a meta pelo teclado; valores altos no detalhe em 375 px.
- 27/12/2026, noite 2, tarefa 9 (UI/UX, Parceiro): APROVADA, 1 ciclo de correção (o texto não dizia que, sem limite de aprovação automática, toda transação nova espera o parceiro). Unit: 42 testes; Feature: 309 testes, 7 pulados, 0 falhas. Build ok. Menor contraste calculado: 5,44:1.
  Fora da lista: `InputError.vue` preserva a dica do campo quando o erro aparece e some.
  Pendências (já eram assim): a busca compara o próprio e-mail diferenciando maiúsculas (`PartnerController.php:44`), e o vínculo recusa depois; RN007.2 a RN007.4 (usuário principal e secundário) não correspondem ao código, e os textos seguem o código.
  Verificar no navegador: buscar, vincular, salvar o limite e desvincular, em 375 px e nos seis temas.
- 27/12/2026, noite 2, tarefa 10 (UI/UX, Categorias): APROVADA, 1 ciclo de correção (5 testes exigiam a estrutura antiga da tela; foram adaptados à nova e o QA conferiu que nenhum ficou mais fraco). Unit: 42 testes; Feature: 309 testes, 7 pulados, 0 falhas. Build ok. Menor contraste calculado: 4,91:1 em texto e 3,23:1 no ícone.
  Fora da lista: novo `CategoryBadges.vue`, `CategoryIntegrationTest.php` e `ThemeSystemTest.php`. Saiu do detalhe o bloco "Transações recentes", que sempre dizia "nenhuma". Só o cabeçalho tem botão principal, como pede o design system.
  Pendências: o formulário não trava o campo tipo quando a categoria tem transações (o servidor recusa e o erro aparece no campo; travar pede uma prop do back); `CategoryIntegrationTest.php:179` ainda fala em abas no nome do método.
  Verificar no navegador: lista, detalhe e formulário em 375 px e nos seis temas; desativar e reativar.
- 27/12/2026, noite 2, tarefa 11 (UI/UX, Notificações e Configurações): APROVADA, 0 ciclos de correção. Unit: 42 testes; Feature: 309 testes, 7 pulados, 0 falhas. Build ok. Menor contraste calculado: 5,11:1 em texto e 3,23:1 em contorno.
  Fora da lista: novo `Settings/ToggleRow.vue`, `Tabs.vue` (sem ícone abaixo de 640 px) e `notificationLink.js`. As quatro abas ficam montadas: o que não foi salvo não se perde ao trocar de aba. As seis opções de e-mail continuam como estavam.
  Pendências: a paginação e o "marcar todas" de Notificações perdem o filtro (back, já era assim); salvar outra aba durante o envio do tema pode cancelá-lo sem aviso (já era assim); tipo de aviso desconhecido aparece com a chave crua (`notificationLink.js:24`); o rótulo do orçamento em Geral não diz a moeda ao leitor de tela (`GeneralSettings.vue:49`).
  Verificar no navegador: abas em 375 px, chaves de liga e desliga e lista de avisos nos seis temas.
- 27/12/2026, noite 2, tarefa 12 (UI/UX, Perfil e segurança da conta): APROVADA, 1 ciclo de correção (a exclusão ficava colada no cartão anterior no desktop). Unit: 42 testes; Feature: 309 testes, 7 pulados, 0 falhas. Build ok. Menor contraste calculado: 5,84:1 em texto. Única cor fixa: o fundo claro do QR code.
  Fora da lista: `ActionSection.vue` e `SectionTitle.vue` (título virou `h2`). O 2FA e a confirmação de senha agora mostram falha de conexão com "Tentar de novo". O texto da exclusão diz o que some e o que fica com o parceiro.
  Pendência (já era assim): desativar o 2FA não limpa o QR code da tela; ao reativar na mesma página com falha na busca, o antigo continua visível (`TwoFactorAuthenticationForm.vue`, `disableTwoFactorAuthentication`).
  Verificar no navegador: ativar, confirmar e desativar o 2FA com aplicativo real, QR no escuro, códigos em 375 px, sessões e o modal de exclusão.
- 27/12/2026, noite 2, tarefa 13 (UI/UX, entrada): APROVADA, 0 ciclos de correção. Unit: 42 testes; Feature: 309 testes, 7 pulados, 0 falhas. Build ok; `app.js` com 1.083,61 kB. Menor contraste calculado: 5,44:1 em texto e 3,52:1 em contorno de campo.
  A página inicial usa a frase "Finanças de vocês em um só lugar", tem uma única ação principal e só cita o que o app faz. Ela não usa mais a `UnifiedNavbar`. Termos e privacidade só mudaram de enquadramento e estão inalcançáveis hoje (recurso desligado em `config/jetstream.php:61`).
  Pendências: partes de visitante da `UnifiedNavbar.vue` (`:184`, `:311`, `canLogin`, `canRegister`) sem uso, para a tarefa 15; no celular, a ordem do Tab em login, cadastro e 2FA difere da visual; o nome do app é lido duas vezes no topo da página inicial; o login não tem link para o cadastro (já não tinha).
  Verificar no navegador: página inicial, login, cadastro, recuperação e 2FA em 375 px e nos seis temas.
- 27/12/2026, noite 2, tarefa 14 (Performance, ícones): APROVADA, 1 ciclo de correção (o `Vite::prefetch` baixava o conjunto completo em toda visita). Unit: 42 testes; Feature: 309 testes, 7 pulados, 0 falhas. Build ok.
  `app.js`: antes 1.083,61 kB (gzip 302,85 kB), depois 341,24 kB (gzip 114,49 kB). O conjunto completo (823,35 kB, gzip cerca de 202 kB) só é baixado quando aparece um ícone gravado fora dos 115 registrados; se falhar, fica o ícone padrão. O script temporário não achou nenhum nome faltando.
  Fora da lista: `DashboardGoals`, `GoalProgress`, `GoalForm` e `IconSelector`, que mostram ícone vindo do banco. `iconHelper.js` não precisou mudar.
  Ícone novo em tela, seletor ou seeder precisa entrar em `resources/js/icons.js`. No deploy, conferir se o servidor comprime `.mjs`; com CDN, precisa de CORS e de `ASSET_URL` no build.
  Verificar no navegador: ícones em todas as telas e uma categoria ou meta com ícone fora do seletor.
- 27/12/2026, noite 2, tarefa 15 (Limpeza, fechamento): APROVADA, 0 ciclos de correção. Unit: 40 testes; Feature: 306 testes, 7 pulados, 0 falhas. Build ok; `app.js` com 341,24 kB. A contagem caiu só pelos 5 testes que cobriam métodos removidos.
  Saíram 7 métodos de `TransactionService`, 9 de `User`, 8 componentes sem uso (os 7 da lista e `Dropdown.vue`) e as partes de visitante da navbar. A varredura de cores só traz o fundo claro do QR code. O `tests.yml` ganhou um job de build, que ainda não rodou no GitHub.
  Pendências: o servidor ainda envia `comparison` ao Início, sem uso, e a prop deve aparecer como atributo solto no HTML (`DashboardController.php:58` e `:89`; `PageQueriesTest.php:169` a lê); `utils/validators.js` não é usado, mas `rules.mdc:414` manda usá-lo; `Transaction::scopePendingApproval` segue sem uso.

## Parecer final da noite 2 (27/12/2026): APROVADO
- 15 tarefas concluídas, 0 bloqueadas. Ciclos de correção: 1 nas tarefas 4, 5, 7, 8, 9, 10, 12 e 14; 0 nas demais.
- Unit: 40 testes; Feature: 306 testes; 0 falhas, 7 pulados com motivo. Build passa; `app.js` foi de 1.083,53 kB para 341,24 kB. Pint: os 33 arquivos PHP alterados passam; no projeto, 28 fora do padrão (eram 49).
- Nenhuma mudança em `database/`, `.env` não versionado, nenhum segredo nos commits. Sem push nem merge.
- Não verificado: nada foi aberto no navegador; as travas de concorrência não foram testadas em MySQL; o job de build não rodou no GitHub.

### Problemas abertos, por gravidade
1. **Aprovação de dados não vistos (já era assim).** Se quem criou edita a pendente com a tela do parceiro aberta, a aprovação vale para os dados novos. Resolver exige enviar a versão pelo front (`TransactionService.php`).
2. **Excluir conta.** Transação do parceiro gravada no mesmo instante pode dar 500, sem perda de dado (`DeleteUser.php:66`). Os comentários dele nas transações apagadas somem.
3. **Metas (já era assim).** Meta pausada não pode ser reativada pela tela; no Início, o Editar do detalhe não faz nada (`Dashboard.vue:452`).
4. **2FA (já era assim).** Desativar e reativar na mesma página pode mostrar o QR antigo, se a busca falhar (`TwoFactorAuthenticationForm.vue:137`).
5. **Produção.** `trustProxies` para o HSTS atrás de proxy, cabeçalhos em arquivos estáticos e compressão de `.mjs` (ver `PRODUCTION_CHECKLIST.md`).
6. **`comparison` sem uso (desta branch, baixo).** O servidor ainda envia a prop, que vira um atributo solto no HTML do Início (`DashboardController.php:89`).

Antes de abrir ao público, o mais grave continua sendo o consentimento do parceiro (`TASKS.md`, "Fora do night shift").

### Conferir no navegador, em ordem
1. Ícones em todas as telas, e uma categoria ou meta com ícone fora do seletor.
2. Aprovar, recusar, contribuir com uma meta e o aviso de meta sem link.
3. Ativar e desativar o 2FA, com o QR no escuro.
4. Modais pelo teclado: foco, Escape e um aberto a partir do outro.
5. Aviso de limite excedido e troca de tema.
6. 375 px e os seis temas, telas de entrada incluídas, e datas digitadas à mão em Transações.

## Noite 3 (27/12/2026)
- 27/12/2026, noite 3, tarefa 1 (comentário de ex-parceiro): APROVADA, 0 ciclos de correção. `CommentPolicy::update` e `delete` exigem também `view` na transação; 3 testes novos. Unit 40, Feature 334 (7 pulados), 0 falhas; Pint passa nos 2 arquivos.
- 27/12/2026, noite 3, tarefa 2 (limite por IP em cadastro e recuperação de senha): APROVADA, 0 ciclos. Limitador `guest-forms` no grupo web, por IP e por rota: `/register` 10/min e 30/h, `/forgot-password` 5/min e 20/h, `/reset-password` 10/min e 30/h (erro de validação também conta). 12 testes novos; Unit 40, Feature 346 (7 pulados), 0 falhas. Pendência: sem `trustProxies`, atrás de proxy o limite vira global (tarefa 7).
- 27/12/2026, noite 3, tarefa 3 (teto e casas decimais dos valores): APROVADA, 0 ciclos. `decimal:0,2` e `max:99999999.99` nas cinco validações, com mensagens em português; `GoalService::addContribution` recusa a contribuição que estoura o total, antes de gravar. 5 testes novos; Unit 40, Feature 351 (7 pulados), 0 falhas. Pendências: `monthly_budget` e `auto_approve_amount` têm `max` mas não `decimal:0,2`; o estouro não foi testado em MySQL.
- 27/12/2026, noite 3, tarefa 4 (saldo negativo falso no Início): APROVADA, 0 ciclos. `DashboardBalanceCalculator` arredonda somas e saldos a 2 casas depois de somar, sem `-0`; payload do Início sem mudança de chaves. 3 testes novos; Unit 43, Feature 351 (7 pulados), 0 falhas. Pendências: `DashboardChartBuilder:96` ainda soma sem arredondar; `calculateVariation` inverte o sinal com saldo anterior negativo.
- 27/12/2026, noite 3, tarefa 5 (aprovar confere o que foi visto): APROVADA, 0 ciclos. `PATCH /transactions/{id}/approve` exige `amount`, `type`, `date` e `category_id` e compara com o registro travado; lista e modal (também no Início) enviam o que estava na tela ao abrir a confirmação. Fora da lista, aceitos pelo QA: `ApproveTransactionRequest.php`, `Dashboard.vue`, `utils/transactionStatus.js`. Unit 43, Feature 362 (7 pulados), 0 falhas; build passa, `app.js` 342,25 kB.
  Pendências: modal aberto por aviso de item fora da página fecha após a recusa, em vez de mostrar os dados novos (`useTransactionsPage.js:146-158`); RN007.4 (só o Usuário Principal aprova) diverge do código; nada visto no navegador nem em MySQL.
- 27/12/2026, noite 3, tarefa 6 (trava de produção nos seeders de teste): APROVADA, 0 ciclos. `DashboardTestDataSeeder`, `UserAutoApproveSeeder`, `TransactionSeeder` e `GoalSeeder` lançam `RuntimeException` em produção antes de qualquer consulta; 8 casos novos. Unit 43, Feature 370 (7 pulados), 0 falhas. Pendências: a trava depende de `APP_ENV=production`; `PRODUCTION_CHECKLIST.md:41` ainda diz que os quatro não têm trava.
- 28/12/2026, noite 3, tarefa 7 (proxy confiável e checagem de saúde): APROVADA, 0 ciclos. `config/trustedproxy.php` lê `TRUSTED_PROXIES` (IPs e CIDR por vírgula, ou `*`; vazio não muda nada); só `X-Forwarded-For`, `-Proto` e `-Port` são aceitos. `/up` faz `select 1` e responde 500 sem detalhes (página padrão do framework; com debug ligado, texto "Serviço indisponível."). `.env.example` com os quatro nomes comentados; `SESSION_SECURE_COOKIE=false`, que estava ativo, ficou comentado. Fora da lista, aceito pelo QA: `app/Exceptions/DatabaseUnavailableException.php`. 15 testes novos; Unit 43, Feature 385 (7 pulados), 0 falhas.
  Pendências: em Laravel Cloud, Forge e Vapor, `X-Forwarded-Host` e `-Prefix` deixam de ser aceitos; sem `TRUSTED_PROXIES`, o framework confia em `*` quando o Host termina em `.on-forge.com` ou `.on-vapor.com` (já era assim); o teste do `/up` com 500 não confere o corpo; nada testado atrás de proxy real nem com MySQL fora do ar.
- 28/12/2026, noite 3, tarefa 8 (nome e logo Juneta): APROVADA, 0 ciclos. Cinco SVGs copiados de `docs/design-system/marca/` e idênticos à origem; componentes renomeados para `JunetaLogo.vue` e `JunetaIcon.vue`; nome trocado em `Welcome.vue`, `manifest.json`, `app.blade.php`, `.env.example` e nos seis cabeçalhos (que diziam "GJ Finance Hub"). Logo: 32 x ~103 px no menu, 48 x ~155 px nas telas de autenticação, símbolo 96 x 96 nas boas-vindas. Fora da lista, aceito pelo QA: `resources/js/app.js` (reserva do título). Unit 43, Feature 385 (7 pulados), 0 falhas; build passa, `app.js` 342,24 kB (gzip 114,98 kB).
  Pendências: o build desta máquina ainda põe "SyncFinance" no título das abas, por causa do `VITE_APP_NAME` do `.env` real (trocar `APP_NAME` lá e refazer o build; efeitos em `PRODUCTION_CHECKLIST.md:9`); nada visto no navegador (claro/escuro, 375 px, favicon, PWA).
- 28/12/2026, noite 3, tarefa 9 (assinatura, frase de apoio e público): APROVADA, 0 ciclos. Tela de entrada com "Duas metades, uma conta só.", "O combinado não sai caro." e a explicação para qualquer dupla; descrição nova em `app.blade.php` e `manifest.json`; "O vínculo de vocês" em `PartnerSettings.vue`; `rebranding.md` só com o que falta (gráfico "Quem pagou" e seeder das 15 categorias). Unit 43, Feature 385 (7 pulados), 0 falhas; build passa, `app.js` 342,24 kB (gzip 114,99 kB; era 342,25 kB e 114,99 kB antes das tarefas 8 e 9).
  Pendências: `docs/design-system/README.md:7` ainda diz que o app usa a marca antiga; "as duas acompanham saldo e metas" pode sugerir metas compartilhadas, e cada meta é só de quem a criou; nada visto no navegador.
- 28/12/2026, noite 3, tarefa 10 (fluxos herdados do Laravel no GitHub): APROVADA, 0 ciclos. Removidos `issues.yml`, `pull-requests.yml` e `update-changelog.yml`; `tests.yml` ganhou `composer audit` e `npm audit` no job `build`, com `continue-on-error` no passo. Hoje: `composer audit` com 141 avisos em 21 pacotes (1 crítico, 29 altos, 87 médios, 24 baixos); `npm audit` com 24 vulnerabilidades (5 críticas, 14 altas, 5 moderadas). Unit 43, Feature 385 (7 pulados), 0 falhas. Pendência: só um push confirma a execução no GitHub Actions.

## Parecer final da noite 3 (28/12/2026): APROVADO
- 10 tarefas concluídas, 0 bloqueadas, 0 ciclos de correção em todas. Dez commits, de `5ae9e9c` a `c1e4767`.
- Unit: 43 testes; Feature: 385 testes; 0 falhas, 7 pulados com motivo (eram 40 e 331). Build passa em 6,41 s; `app.js` 342,24 kB (gzip 114,99 kB), `app.css` 101,39 kB (gzip 16,92 kB). Pint: nenhum arquivo tocado na noite fora do padrão; no projeto, 18 de 181 (eram 24).
- Nenhuma migration alterada, `.env` não versionado, nenhum segredo nos commits, nenhum teste removido ou enfraquecido. Sem push nem merge.
- Não verificado: nada foi aberto no navegador; travas e estouro de coluna não foram testados em MySQL; proxy real e banco fora do ar; o `tests.yml` não rodou no GitHub.

### Problemas abertos, por gravidade
1. **Dependências (já era assim, alta).** `composer audit`: 141 avisos em 21 pacotes (1 crítico, 29 altos); `npm audit`: 24 vulnerabilidades (5 críticas, 14 altas). No CI as auditorias só registram.
2. **Nome no `.env` real.** O build desta máquina ainda põe "SyncFinance" no título das abas (`VITE_APP_NAME`). Trocar `APP_NAME` no `.env` e refazer o build; efeitos em `PRODUCTION_CHECKLIST.md:9`. `config/app.php:16` ainda tem `Laravel` como padrão.
3. **Modal após recusa de aprovação (baixa).** Transação aberta por aviso, ou logo depois de salvar, e fora da página da lista: o modal fecha em vez de mostrar os dados novos (`useTransactionsPage.js:146-158`). As mensagens de `ApproveTransactionRequest.php:36` não aparecem na tela, só "Erro ao aprovar transação".
4. **Proxy (baixa).** Em Laravel Cloud, Forge e Vapor, `X-Forwarded-Host` e `-Prefix` deixam de ser aceitos; sem `TRUSTED_PROXIES`, o framework confia em `*` quando o Host termina em `.on-forge.com` ou `.on-vapor.com`.
5. **Validação e cálculo (baixa).** `monthly_budget` e `auto_approve_amount` sem `decimal:0,2`; `DashboardChartBuilder:96` soma sem arredondar; `calculateVariation` inverte o sinal com saldo anterior negativo.
6. **Documentos que ficaram falsos.** `PRODUCTION_CHECKLIST.md` linhas 8 (reserva do título agora é Juneta), 41 (seeders já têm trava) e 47 (`/up` já responde 500); `docs/design-system/README.md:7` (o app já usa a marca nova).
7. **Texto.** "As duas acompanham saldo e metas" pode sugerir metas compartilhadas; cada meta é só de quem a criou. RN007.4 (só o Usuário Principal aprova) diverge do código.
8. **Testes (baixa).** `TransactionApprovalTest.php` usa `@test` e `@dataProvider` em comentário, que o PHPUnit 12 deixa de aceitar; o teste do `/up` com 500 não confere o corpo.

### Conferir no navegador, em ordem
1. Aprovar com a transação alterada em outra aba: pela lista, pelo modal no Início e pelo modal aberto por aviso. Deve recusar, mostrar os dados atuais e aprovar na segunda tentativa.
2. Aprovação normal pelos três caminhos.
3. Logo no menu e nas telas de entrada, em claro e escuro e a 375 px.
4. Tela de boas-vindas: assinatura, frase de apoio e quebra de linha no celular.
5. Cadastro e "esqueci a senha" repetidos até o aviso de muitas tentativas.
6. Valor acima de R$ 99.999.999,99 e com três casas, em transação, meta e contribuição, e contribuição que estoura o total da meta.
7. Início com receita 0,30 e despesas 0,10 e 0,20: saldo zero, sem sinal negativo.
8. Título da aba (depois de trocar o `.env` e refazer o build), favicon e instalação do app.
9. Subtítulo da tela Parceiro.
10. No GitHub, depois do push: só `tests.yml` roda, com os dois passos de auditoria no log.
