# Checklist manual do go-live

Só o que depende de uma pessoa. O restante está no `TASKS.md`.

## Antes de abrir ao público
- [ ] Decidir os itens de "Fora do night shift" do `TASKS.md`, em especial a confirmação de e-mail no cadastro.
- [ ] Rodar a migration `create_partner_invitations_table` antes de publicar a versão com o convite de parceiro; sem a tabela, a tela Parceiro dá erro.
- [ ] Atualizar dependências e testar. O `composer audit` aponta avisos em 21 pacotes, com 1 crítico e 3 altos em `laravel/framework`; o `npm audit`, 24 (5 críticos, a maioria em ferramentas de build). Ficou fora da noite porque muda `vendor` e `node_modules`, que o `git reset` não desfaz.
- [ ] Revisar os textos de termos de uso e privacidade (LGPD: são dados financeiros) e ligar o recurso no Jetstream.
- [ ] Ver no navegador as telas alteradas pelo night shift, nos seis temas (ameixa, rosa e azul, claro e escuro), no celular e no desktop.
- [ ] Conferir no navegador e no celular o favicon e a instalação do app (ícones novos já estão em `public/`).

## Servidor e domínio
- [ ] Hospedagem com PHP 8.2 ou mais novo e raiz do site apontando para `public/`.
- [ ] Domínio, DNS e certificado SSL, com redirecionamento de HTTP para HTTPS.
- [ ] Permissão de escrita em `storage/` e `bootstrap/cache/`.
- [ ] Se o HTTPS terminar em um proxy ou balanceador, configurar `trustProxies` em `bootstrap/app.php`; sem isso o HSTS não é enviado.
- [ ] Repetir os cabeçalhos de segurança no servidor web para os arquivos estáticos, que não passam pelo Laravel.
- [ ] Ativar compressão também para `.mjs`, junto com `.js` e `.css`.
- [ ] Se usar CDN, definir `ASSET_URL` antes do `npm run build` e liberar CORS para o domínio do site.

## Variáveis de ambiente reais
- [ ] `APP_KEY` nova, gerada no servidor e guardada em local seguro.
- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` com https, `APP_NAME`, `APP_LOCALE=pt_BR`.
- [ ] `DB_*` com usuário próprio do banco, sem ser root.
- [ ] `SESSION_DOMAIN`, `SESSION_SECURE_COOKIE=true` e `SANCTUM_STATEFUL_DOMAINS`.
- [ ] `LOG_LEVEL` e canal de log de produção.
- [ ] `MAIL_*` com credenciais SMTP reais: a recuperação de senha depende disso. Configurar SPF e DKIM no DNS.

## Banco de dados
- [ ] Backup automático diário, com uma restauração testada.
- [ ] Backup manual e depois `php artisan migrate --force` em produção.
- [ ] Rodar só `php artisan db:seed --class=CategorySeeder --force`. Pode ser repetido sem duplicar. Em produção, o `db:seed` completo também roda só ele.
- [ ] Conferir que não existem `usuario1@teste.com`, `usuario2@teste.com` nem `test@example.com`.

## Publicação e acompanhamento
- [ ] `composer install --no-dev --optimize-autoloader`, `npm ci` e `npm run build`.
- [ ] `php artisan optimize` só no servidor, nunca na máquina onde os testes rodam.
- [ ] Monitorar `/up` e acompanhar os erros de log.
- [ ] Revisar a branch `feat/night-shift`, fazer o merge e o push.
