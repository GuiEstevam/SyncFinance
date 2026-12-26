# NIGHT LOG

- 26/12/2026, tarefa 1 (Segurança, dados do parceiro na listagem e no `comment_sync`): APROVADA, 1 ciclo de correção (faltava `auth.user.partner` na listagem). Feature: 174 testes, 14 falhas da linha de base.
  Pendência vista no código: o parceiro inteiro também sai em `DashboardController.php:82` (`auth.user.partner`; a tarefa 4 remove essa prop) e em `PartnerController.php:21` (`partner`).
- 26/12/2026, tarefa 2 (Segurança, validação da categoria da transação): APROVADA, 0 ciclos de correção. Quem não pode editar a transação agora recebe 403 antes da validação. Feature: 184 testes, 14 falhas da linha de base.
  Pendências: o modal de edição não lista a categoria inativa já usada (`EditTransactionModal.vue:265`, já era assim; o id segue no envio). A RN010.5 fala em categorias compartilhadas entre usuários; valeu a tarefa (só global ou própria), decisão sua.
- 26/12/2026, tarefa 3 (Segurança, vínculo de parceiro): APROVADA, 0 ciclos de correção. Limites por usuário: busca 10/min, vínculo 5/min. Feature: 197 testes, 14 falhas da linha de base. A concorrência real no MySQL não foi testada (o SQLite ignora `lockForUpdate`).
  Pendências em `PartnerSettings.vue`: não mostra `linkForm.errors`, o 429 do vínculo abre um modal cru e a busca não pede JSON (e-mail inexistente deve aparecer como "Erro de conexão"). Vínculos inconsistentes já gravados no banco não são corrigidos sozinhos.
