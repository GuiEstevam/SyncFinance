#!/usr/bin/env bash
#
# Deploy do dia a dia da Juneta. Roda no servidor, na raiz do projeto: bash deploy.sh
#
# Ordem: checagens -> manutenção -> backup do banco -> git pull -> composer, migrate,
# build e cache -> reabre o site e confere /up e /login pelo endereço público.
#
# Falhou antes de o código mudar: o site reabre sozinho (se já não estava em manutenção).
# Falhou depois: fica em manutenção. Ver "Voltar à versão anterior" em docs/DEPLOY.md.
#
# Não usa sudo e não mexe em Nginx, certificado, PHP-FPM nem nos outros sites do servidor.
#
# Opções: --skip-pull  --skip-backup (só com backup feito à mão)  --skip-build  --skip-smoke
#
set -euo pipefail

# O bloco { } faz o bash ler o arquivo inteiro antes de rodar: o git pull pode trocar este script.
{
cd "$(dirname "${BASH_SOURCE[0]}")"
umask 022

SKIP_PULL=0 SKIP_BACKUP=0 SKIP_BUILD=0 SKIP_SMOKE=0
for arg in "$@"; do
    case "$arg" in
        --skip-pull) SKIP_PULL=1 ;;
        --skip-backup) SKIP_BACKUP=1 ;;
        --skip-build) SKIP_BUILD=1 ;;
        --skip-smoke) SKIP_SMOKE=1 ;;
        *) echo "Uso: bash deploy.sh [--skip-pull] [--skip-backup] [--skip-build] [--skip-smoke]"; exit 1 ;;
    esac
done

fail() { echo "Erro: $*" >&2; exit 1; }

env_get() {
    local val
    val="$(grep -E "^$1=" .env | tail -n1 | cut -d= -f2- | tr -d '\r' || true)"
    val="${val#\"}"; val="${val%\"}"
    printf '%s' "$val"
}

MAINTENANCE=0  # este script pôs o site em manutenção
CHANGED=0      # código ou banco podem ter mudado
WAS_DOWN=0     # já estava em manutenção antes
HEAD_BEFORE=""

site_down() {
    MAINTENANCE=1
    php artisan down --render="errors::503" --retry=60 --no-interaction
}

on_exit() {
    local code=$?
    [[ "$code" -ne 0 && "$MAINTENANCE" -eq 1 ]] || return 0
    echo "" >&2
    if [[ "$CHANGED" -eq 1 ]]; then
        echo "Deploy interrompido. O site ficou em manutenção." >&2
        echo "    Versão antes deste deploy: ${HEAD_BEFORE}" >&2
        echo "    Corrija e rode de novo, ou siga 'Voltar à versão anterior' em docs/DEPLOY.md." >&2
    elif [[ "$WAS_DOWN" -eq 1 ]]; then
        echo "Deploy interrompido sem alterar nada. O site já estava em manutenção e continua assim." >&2
    else
        echo "Deploy interrompido sem alterar nada. Reabrindo o site." >&2
        php artisan up --no-interaction || echo "AVISO: rode php artisan up à mão." >&2
    fi
}
trap on_exit EXIT

# --- 1. Checagens (nada é alterado) ---
for bin in php composer git npm curl; do
    command -v "$bin" >/dev/null 2>&1 || fail "$bin não encontrado."
done
[[ -f .env ]] || fail ".env não encontrado."
[[ "$(env_get APP_KEY)" == base64:?* ]] || fail "APP_KEY ausente ou inválida no .env."
[[ "$(env_get APP_ENV)" == production ]] || fail "APP_ENV precisa ser production. Este script é só do servidor."
[[ "$(env_get APP_DEBUG)" == false ]] || fail "APP_DEBUG precisa ser false."
APP_URL="$(env_get APP_URL)"
[[ -n "$APP_URL" ]] || fail "APP_URL vazia no .env."
git symbolic-ref -q HEAD >/dev/null || fail "o repositório não está em uma branch (git switch master)."
[[ -z "$(git status --porcelain -uno)" ]] || fail "há arquivos do projeto modificados no servidor (git status)."
HEAD_BEFORE="$(git rev-parse HEAD)"

# --- 2. Manutenção ---
[[ ! -f storage/framework/down ]] || WAS_DOWN=1
FIRST_INSTALL=0
[[ -f vendor/autoload.php ]] || FIRST_INSTALL=1
if [[ "$FIRST_INSTALL" -eq 0 ]]; then
    echo "==> Manutenção"
    site_down
fi

# --- 3. Backup ---
if [[ "$FIRST_INSTALL" -eq 1 || "$SKIP_BACKUP" -eq 1 ]]; then
    echo "==> Backup do banco pulado"
else
    echo "==> Backup do banco"
    bash scripts/backup_db.sh || fail "o backup falhou; nada foi alterado."
fi

# --- 4. Código ---
if [[ "$SKIP_PULL" -eq 0 ]]; then
    echo "==> git pull"
    if ! git pull --ff-only; then
        [[ "$(git rev-parse HEAD)" == "$HEAD_BEFORE" && -z "$(git status --porcelain -uno)" ]] || CHANGED=1
        fail "git pull falhou."
    fi
fi
CHANGED=1

# --- 5. Dependências, banco, telas e cache ---
echo "==> Composer"
composer install --no-dev --optimize-autoloader --no-interaction --no-progress
[[ "$MAINTENANCE" -eq 1 ]] || site_down

# A config em cache é da versão anterior; sem limpar, o migrate a usaria
php artisan config:clear --no-interaction

echo "==> Migrations"
php artisan migrate --force --no-interaction

if [[ "$SKIP_BUILD" -eq 0 ]]; then
    echo "==> Build das telas"
    npm ci --no-audit --no-fund
    npm run build
fi
[[ -f public/build/manifest.json ]] || fail "public/build/manifest.json não existe."

echo "==> Cache"
php artisan optimize --no-interaction

# --- 6. Reabertura e conferência ---
php artisan up --no-interaction
if [[ "$SKIP_SMOKE" -eq 0 ]]; then
    echo "==> Conferindo ${APP_URL}"
    for path in /up /login; do
        if ! curl -fsS --max-time 20 --retry 2 -o /dev/null "${APP_URL}${path}"; then
            site_down
            fail "${APP_URL}${path} não respondeu como esperado."
        fi
        echo "    ${path} ok"
    done
fi
MAINTENANCE=0

echo ""
echo "Deploy concluído: $(git log -1 --format='%h %s')"
exit 0
}
