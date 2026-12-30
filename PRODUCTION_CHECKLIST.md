# Checklist manual do go-live

Só o que depende de uma pessoa. O restante está no `TASKS.md`.

## Marca Juneta
- [ ] Registrar `juneta.com.br` no Registro.br (e `juneta.app`, se quiser). Em 27/12/2026 os dois estavam livres.
- [ ] Se o app for aberto a outras pessoas, pedir a marca Juneta no INPI, nas classes 9, 36 e 42. A busca de 27/12/2026 não achou marca igual.
- [ ] Depois da tarefa 8 da noite 3, trocar `APP_NAME` e `VITE_APP_NAME` para `Juneta` no `.env` local e no de produção, e rodar `npm run build` de novo: o título das páginas vem de `VITE_APP_NAME` e é gravado no build (sem ela, vira "Laravel").
- [ ] Saber o que a troca de `APP_NAME` causa: o cookie de sessão muda de nome e todos saem da conta uma vez; os prefixos de cache mudam; e quem já cadastrou a verificação em duas etapas continua vendo "SyncFinance" no aplicativo autenticador até cadastrar de novo.
- [ ] Decidir o que fazer com o nome antigo em `CLAUDE.md`, `.cursor/rules/rules.mdc` e nos documentos de `docs/`.

## Antes de abrir ao público
- [ ] Decidir os itens de "Fora do night shift" do `TASKS.md`, em especial a confirmação de e-mail no cadastro.
- [ ] Rodar a migration `create_partner_invitations_table` antes de publicar a versão com o convite de parceiro; sem a tabela, a tela Parceiro dá erro.
- [ ] Atualizar dependências e testar. O `composer audit` aponta avisos em 21 pacotes, com 1 crítico e 3 altos em `laravel/framework`; o `npm audit`, 24 (5 críticos, a maioria em ferramentas de build). Ficou fora da noite porque muda `vendor` e `node_modules`, que o `git reset` não desfaz.
- [ ] Revisar os textos de termos de uso e privacidade (LGPD: são dados financeiros) e ligar o recurso no Jetstream.
- [ ] Ver no navegador as telas alteradas pelo night shift, nos seis temas (ameixa, rosa e azul, claro e escuro), no celular e no desktop. Na noite 3, conferir o logo Juneta no menu, na tela de entrada e nas telas de login, e a tela de aprovar transação.
- [ ] Conferir no navegador e no celular o favicon e a instalação do app, agora com o nome Juneta.

## Servidor e domínio
- [ ] Hospedagem com PHP 8.2 ou mais novo e raiz do site apontando para `public/`.
- [ ] Domínio, DNS e certificado SSL, com redirecionamento de HTTP para HTTPS.
- [ ] Permissão de escrita em `storage/` e `bootstrap/cache/`.
- [ ] Se o HTTPS terminar em um proxy, CDN ou balanceador, preencher `TRUSTED_PROXIES` (criada na tarefa 7 da noite 3). Sem isso, os endereços saem em `http://`, o HSTS não é enviado e o limite de login enxerga um IP só.
- [ ] Repetir os cabeçalhos de segurança no servidor web para os arquivos estáticos, que não passam pelo Laravel.
- [ ] Ativar compressão também para `.mjs`, junto com `.js` e `.css`.
- [ ] Se usar CDN, definir `ASSET_URL` antes do `npm run build` e liberar CORS para o domínio do site.

## Variáveis de ambiente reais
- [ ] `APP_KEY` nova, gerada no servidor e guardada em local seguro. Para trocar a chave depois sem derrubar sessões, usar `APP_PREVIOUS_KEYS`.
- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` com https, `APP_NAME` e `VITE_APP_NAME`, `APP_LOCALE=pt_BR`.
- [ ] `DB_*` com usuário próprio do banco, sem ser root.
- [ ] `SESSION_DOMAIN`, `SESSION_SECURE_COOKIE=true` e `SANCTUM_STATEFUL_DOMAINS`.
- [ ] `LOG_LEVEL` e canal de log de produção. Com `LOG_LEVEL=warning`, o registro da transferência de categorias na exclusão de conta, que é gravado como `info`, não aparece.
- [ ] `MAIL_*` com credenciais SMTP reais, e `MAIL_FROM_NAME` com o nome novo: a recuperação de senha depende disso. Configurar SPF e DKIM no DNS.

## Banco de dados
- [ ] Backup automático diário, com uma restauração testada.
- [ ] Backup manual e depois `php artisan migrate --force` em produção.
- [ ] Rodar só `php artisan db:seed --class=CategorySeeder --force`. Pode ser repetido sem duplicar, e é ele que troca os emojis das 15 categorias padrão já gravadas por ícones. Em produção, o `db:seed` completo também roda só ele.
- [ ] Nunca rodar em produção `DashboardTestDataSeeder`, `UserAutoApproveSeeder`, `TransactionSeeder` nem `GoalSeeder`. Até a tarefa 6 da noite 3, eles não têm trava, e o primeiro apaga transações.
- [ ] Conferir que não existem `usuario1@teste.com`, `usuario2@teste.com` nem `test@example.com`.

## Publicação e acompanhamento
- [ ] `composer install --no-dev --optimize-autoloader`, `npm ci` e `npm run build`.
- [ ] `php artisan optimize` só no servidor, nunca na máquina onde os testes rodam.
- [ ] Monitorar `/up` e acompanhar os erros de log. Até a tarefa 7 da noite 3, `/up` responde 200 mesmo com o banco fora do ar.
- [ ] Depois de remover os fluxos herdados do Laravel (tarefa 10 da noite 3), conferir no GitHub que só `tests.yml` roda.
- [ ] Revisar a branch `feat/night-shift`, fazer o merge e o push.
