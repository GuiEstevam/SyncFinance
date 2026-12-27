# Checklist manual do go-live

Só o que depende de uma pessoa. O restante está no `TASKS.md`.

## Antes de abrir ao público
- [ ] Decidir os itens de "Fora do night shift" do `TASKS.md`, em especial o consentimento do parceiro.
- [ ] Atualizar dependências e testar. O `composer audit` aponta avisos em 21 pacotes, com 1 crítico e 3 altos em `laravel/framework`; o `npm audit`, 24 (5 críticos, a maioria em ferramentas de build). Ficou fora da noite porque muda `vendor` e `node_modules`, que o `git reset` não desfaz.
- [ ] Revisar os textos de termos de uso e privacidade (LGPD: são dados financeiros) e ligar o recurso no Jetstream.
- [ ] Ver no navegador as telas alteradas pelo night shift, nos quatro temas, no celular e no desktop.
- [ ] Fornecer o `favicon.ico` (o atual está vazio) e ícones PWA de 192 e 512 px (o manifest usa a mesma imagem para os dois).

## Servidor e domínio
- [ ] Hospedagem com PHP 8.2 ou mais novo e raiz do site apontando para `public/`.
- [ ] Domínio, DNS e certificado SSL, com redirecionamento de HTTP para HTTPS.
- [ ] Permissão de escrita em `storage/` e `bootstrap/cache/`.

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
