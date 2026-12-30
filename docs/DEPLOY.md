# Deploy da Juneta

Endereço: https://juneta.guiestevam.com.br, na VPS `nerdolaminer` (167.172.45.138), em `/var/www/juneta`.
O servidor tem outros sites. Nada aqui altera os deles: a Juneta tem banco, usuário, PHP-FPM e site no Nginx próprios.

## Publicar uma versão nova

Com a mudança já na `master` do GitHub:

```bash
ssh nerdolaminer
cd /var/www/juneta && bash deploy.sh
```

O script põe o site em manutenção, faz backup do banco, atualiza o código, roda migrations e build, reabre e confere `/up` e `/login`.
Se falhar antes de mudar o código, reabre sozinho. Se falhar depois, o site fica em manutenção e a mensagem mostra a versão anterior.

## Primeira instalação (uma vez só)

O DNS (`juneta`, registro A na KingHost) foi criado em 30/12/2026.

1. No PC, envie os arquivos de preparo:

   ```bash
   scp -r deploy nerdolaminer:/tmp/juneta-deploy
   ```

2. No servidor, gere a chave de leitura do repositório e cadastre-a no GitHub, em Settings > Deploy keys, **sem** marcar escrita:

   ```bash
   bash /tmp/juneta-deploy/setup-vps.sh key
   ```

3. Rode as etapas, uma por vez, conferindo a mensagem de cada uma:

   ```bash
   bash /tmp/juneta-deploy/setup-vps.sh clone
   bash /tmp/juneta-deploy/setup-vps.sh user
   bash /tmp/juneta-deploy/setup-vps.sh db
   bash /tmp/juneta-deploy/setup-vps.sh dirs
   bash /tmp/juneta-deploy/setup-vps.sh fpm
   bash /tmp/juneta-deploy/setup-vps.sh cert
   bash /tmp/juneta-deploy/setup-vps.sh nginx
   ```

   A etapa `db` cria o `.env` com senha do banco e `APP_KEY` novas. Guarde uma cópia da `APP_KEY` fora do servidor.

4. Preencha `MAIL_*` em `/var/www/juneta/.env`. Sem isso, a recuperação de senha não envia e-mail.

5. Publique, crie as categorias padrão e agende o backup diário:

   ```bash
   cd /var/www/juneta
   bash deploy.sh
   php artisan db:seed --class=CategorySeeder --force
   bash deploy/setup-vps.sh cron
   ```

   Nunca rode os outros seeders em produção.

Mudou o `.env` depois? Rode `php artisan optimize` para valer. Se mudou `APP_NAME` ou `VITE_APP_NAME`, rode o `deploy.sh`, porque o nome entra no build.

## Voltar à versão anterior

Use a versão que o `deploy.sh` mostrou, ou procure em `git log --oneline`:

```bash
cd /var/www/juneta
php artisan down
git reset --hard <versão>
bash deploy.sh --skip-pull
```

As migrations não são desfeitas. Se a versão nova mudou o banco de um jeito que a antiga não aceita, restaure também o backup.
O próximo `deploy.sh` sem `--skip-pull` volta para a `master`: corrija-a antes.

## Backup

- Um a cada deploy e um por dia, às 03:15 de Brasília, em `~/backups/juneta/`. Ficam os 14 mais recentes.
- Registro do backup diário: `~/backups/juneta/backup.log`.
- Eles ficam no mesmo servidor e sem criptografia. Copie para o PC de vez em quando: `scp "nerdolaminer:backups/juneta/db-*.sql.gz" .`

Restaurar **substitui os dados atuais**. Com o site em manutenção:

```bash
gunzip -c ~/backups/juneta/db-AAAAMMDD-HHMMSS.sql.gz | mysql -u juneta -p juneta
```

## Quando algo der errado

- Erros do app: `/var/www/juneta/storage/logs/`. Do Nginx: `/var/log/nginx/juneta-error.log`.
- 502: o PHP-FPM da Juneta parou (`systemctl status php8.2-fpm`).
- Build encerrado no meio (`Killed`): faltou memória no servidor. Rode de novo; se repetir, faça `npm run build` no PC, envie `public/build` por `scp` e use `bash deploy.sh --skip-build`.
