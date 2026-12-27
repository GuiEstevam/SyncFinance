# Sistema Financeiro (GJ Finance Hub / SyncFinance)

Finanças compartilhadas de um casal. Laravel 12, Jetstream/Fortify, Inertia 2, Vue 3, Tailwind 3, MySQL (testes em SQLite na memória). Textos de tela em pt-BR.

## Onde está cada coisa
- Regras de código, toast, ícones e UI: `.cursor/rules/rules.mdc` (fonte única, longa: leia só a seção que precisa). Não copie regras para cá.
- Regras de negócio: `docs/REGRAS_NEGOCIO.md`. Quando o código divergir dela, relate; não escolha um lado sozinho.
- Design system: a marca nova está especificada em `docs/design-system/` (comece pelo `README.md`); no app, tokens e temas ficam em `resources/css/custom.css`; componentes em `resources/js/Components/`.
- Lógica em `app/Services`, autorização em `app/Policies`, validação em `app/Http/Requests`.

## Segurança do banco
- O `.env` aponta para um MySQL real. Nunca rode `migrate`, `db:seed`, `db:wipe` nem `tinker` contra ele, e não edite `.env`.
- Testes só com SQLite em memória (`phpunit.xml`). Se existir `bootstrap/cache/config.php`, NÃO rode testes: a config em cache ignora o `phpunit.xml` e o `RefreshDatabase` apagaria o MySQL. Por isso nunca rode `config:cache` nem `optimize`.
- Migration existente não é editada.

## Comandos (saída sempre filtrada)
- Testes: `php vendor/bin/phpunit --testsuite Unit --do-not-cache-result --colors=never 2>&1 | grep -E "^[0-9]+\) |^Tests:|^OK|rror:" | head -n 40` e o mesmo com `--testsuite Feature`. São independentes: rode as duas em paralelo.
- Estilo PHP: `php vendor/bin/pint --test --dirty 2>&1 | tail -n 30`
- Build: `npm run build 2>&1 | tail -n 15`
- O projeto não tem linter de JavaScript.
- Build e commit só com pedido do usuário. O `/night-shift` é esse pedido, na branch `feat/night-shift`.

## Economia de contexto
- Use Grep/Glob e leia só as linhas relevantes; não releia arquivos inteiros.
- Exploração ampla vai para subagentes, que devolvem só a conclusão com caminhos e linhas.
- Testes, builds e logs entram filtrados (só falhas, `| tail -n 30`).
- Não cole JSON, dumps ou arquivos grandes; resuma e aponte o caminho.

## Compact instructions
Mantenha decisões, arquivos alterados e por quê, pendências e erros abertos. Descarte saídas de comando e leituras já usadas.
