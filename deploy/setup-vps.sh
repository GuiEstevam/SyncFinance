#!/usr/bin/env bash
# Preparo único da VPS (nerdolaminer) para a Juneta. Uma etapa por vez, nesta ordem:
#   bash setup-vps.sh key|clone|user|db|dirs|fpm|cert|nginx|cron
# O passo a passo está em docs/DEPLOY.md. Rode como o usuário que entra por SSH, não como root.
# Só cria coisas da Juneta. Senhas são geradas aqui e vão direto para o .env do servidor.
set -euo pipefail

DOMAIN=juneta.guiestevam.com.br
APP_DIR=/var/www/juneta
REPO=GuiEstevam/SyncFinance
KEY="$HOME/.ssh/deploy_juneta"
FPM_POOL=/etc/php/8.2/fpm/pool.d/juneta.conf
HERE="$(cd "$(dirname "$0")" && pwd)"

fail() { echo "ERRO: $*" >&2; exit 1; }
[[ "$(id -u)" -ne 0 ]] || fail "rode sem sudo; o script pede sudo quando precisa"

step_key() {
    [[ -f "$KEY" ]] || ssh-keygen -q -t ed25519 -N '' -C "juneta-deploy" -f "$KEY"
    if ! grep -qx 'Host github-juneta' "$HOME/.ssh/config" 2>/dev/null; then
        printf '\nHost github-juneta\n  HostName github.com\n  User git\n  IdentityFile %s\n  IdentitiesOnly yes\n' "$KEY" >>"$HOME/.ssh/config"
        chmod 600 "$HOME/.ssh/config"
    fi
    echo "Cadastre esta chave em github.com/$REPO/settings/keys, SEM permissão de escrita:"
    cat "$KEY.pub"
}

step_clone() {
    [[ ! -e "$APP_DIR" ]] || fail "$APP_DIR já existe"
    sudo install -d -o "$(id -un)" -g "$(id -gn)" -m 755 "$APP_DIR"
    git clone --branch master "git@github-juneta:$REPO.git" "$APP_DIR"
}

step_user() {
    id juneta >/dev/null 2>&1 ||
        sudo useradd --system --user-group --no-create-home --home-dir /nonexistent --shell /usr/sbin/nologin juneta
    echo "Usuário juneta pronto (sem acesso a terminal)."
}

step_db() {
    local env_file="$APP_DIR/.env" password app_key
    [[ -f "$APP_DIR/.env.example" ]] || fail "rode a etapa clone antes"
    [[ ! -e "$env_file" ]] || fail "$env_file já existe; não sobrescrevo senhas"
    # O sufixo atende à regra de senha do MySQL (maiúscula, minúscula, número e símbolo)
    password="$(openssl rand -hex 24)Aa1_"
    app_key="base64:$(openssl rand -base64 32)"

    # CREATE USER sem IF NOT EXISTS: se o usuário já existir, para aqui em vez de gravar senha errada
    sudo mysql <<SQL
CREATE DATABASE IF NOT EXISTS juneta CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'juneta'@'127.0.0.1' IDENTIFIED BY '${password}';
CREATE USER 'juneta'@'localhost' IDENTIFIED BY '${password}';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES, LOCK TABLES ON juneta.* TO 'juneta'@'127.0.0.1';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES, LOCK TABLES ON juneta.* TO 'juneta'@'localhost';
SQL

    (umask 077 && cp "$APP_DIR/.env.example" "$env_file")
    set_env() {
        # Troca a linha (comentada ou não) ou acrescenta no fim; o valor não passa pela linha de comando
        VALUE="$2" awk -v key="$1" '
            !done && $0 ~ "^#? ?" key "=" { print key "=" ENVIRON["VALUE"]; done = 1; next }
            { print }
            END { if (!done) print key "=" ENVIRON["VALUE"] }' "$env_file" >"$env_file.tmp"
        cat "$env_file.tmp" >"$env_file"
        rm -f -- "$env_file.tmp"
    }
    umask 077
    set_env APP_ENV production
    set_env APP_DEBUG false
    set_env APP_KEY "$app_key"
    set_env APP_URL "https://$DOMAIN"
    set_env LOG_LEVEL warning
    set_env DB_DATABASE juneta
    set_env DB_USERNAME juneta
    set_env DB_PASSWORD "$password"
    set_env SESSION_SECURE_COOKIE true
    set_env SANCTUM_STATEFUL_DOMAINS "$DOMAIN"
    echo "Banco criado e $env_file gravado. Falta preencher MAIL_* nesse arquivo."
    echo "Guarde uma cópia da APP_KEY fora do servidor: sem ela, a verificação em duas etapas não é lida."
}

step_dirs() {
    [[ -f "$APP_DIR/.env" ]] || fail "rode a etapa db antes"
    command -v setfacl >/dev/null || sudo apt-get install -y acl
    # O site (juneta) e o deploy ($USER) gravam nas mesmas pastas; os outros sites não leem nada delas.
    sudo chgrp juneta "$APP_DIR/.env"
    chmod 640 "$APP_DIR/.env"
    local me dir
    me="$(id -un)"
    for dir in "$APP_DIR/storage" "$APP_DIR/bootstrap/cache"; do
        sudo setfacl -R -m "u:juneta:rwX,u:$me:rwX,o::---" -m "d:u:juneta:rwX,d:u:$me:rwX,d:o::---" "$dir"
    done
    echo "Permissões prontas."
}

step_fpm() {
    [[ ! -e "$FPM_POOL" ]] || fail "$FPM_POOL já existe"
    sudo install -o root -g root -m 644 "$HERE/juneta.fpm.conf" "$FPM_POOL"
    if ! sudo php-fpm8.2 -t; then
        sudo rm -f "$FPM_POOL"
        fail "configuração do PHP-FPM recusada; removida, nada recarregado"
    fi
    sudo systemctl reload php8.2-fpm
    echo "PHP-FPM da Juneta ativo."
}

step_cert() {
    sudo certbot certonly --nginx --non-interactive --keep-until-expiring -d "$DOMAIN"
}

step_nginx() {
    sudo test -f "/etc/letsencrypt/live/$DOMAIN/fullchain.pem" || fail "rode a etapa cert antes"
    [[ ! -e /etc/nginx/sites-enabled/juneta ]] || fail "o site juneta já está ativo no Nginx"
    sudo install -o root -g root -m 644 "$HERE/juneta.nginx.conf" /etc/nginx/sites-available/juneta
    sudo ln -s /etc/nginx/sites-available/juneta /etc/nginx/sites-enabled/juneta
    if ! sudo nginx -t; then
        sudo rm -f /etc/nginx/sites-enabled/juneta
        fail "configuração do Nginx recusada; site desativado, nada recarregado"
    fi
    sudo systemctl reload nginx
    echo "Site ativo em https://$DOMAIN"
}

step_cron() {
    local line="15 6 * * * cd $APP_DIR && bash scripts/backup_db.sh >> \$HOME/backups/juneta/backup.log 2>&1"
    mkdir -p "$HOME/backups/juneta"
    chmod 700 "$HOME/backups/juneta"
    if crontab -l 2>/dev/null | grep -Fq "$APP_DIR && bash scripts/backup_db.sh"; then
        echo "O backup diário já estava agendado."
        return 0
    fi
    { crontab -l 2>/dev/null || true; echo "$line"; } | crontab -
    echo "Backup diário às 06:15 UTC (03:15 em Brasília)."
}

case "${1:-}" in
    key|clone|user|db|dirs|fpm|cert|nginx|cron) "step_$1" ;;
    *) echo "Uso: bash setup-vps.sh key|clone|user|db|dirs|fpm|cert|nginx|cron"; exit 1 ;;
esac
