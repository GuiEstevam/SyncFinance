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
