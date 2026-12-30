#!/usr/bin/env bash
#
# Backup do banco de dados (MySQL/MariaDB) — usado pelo deploy.sh e pelo cron diário.
#
# O que faz:
#   - Lê a conexão que a aplicação usa (scripts/db_client_config.php) e grava as
#     credenciais num arquivo temporário 0600, apagado ao final. A senha nunca vai
#     para a linha de comando nem para a saída do script.
#   - mysqldump --single-transaction --quick, compactado em
#     ${BACKUP_DIR:-$HOME/backups/juneta}/db-AAAAMMDD-HHMMSS.sql.gz
#   - Confere o arquivo (gzip íntegro e dump concluído) antes de dar o backup por feito.
#   - Mantém os ${BACKUP_KEEP:-14} backups mais recentes.
#
# Saída: 0 = backup feito, ou ignorado porque a conexão não é MySQL/MariaDB.
#        diferente de 0 = backup NÃO foi feito (quem chamou deve parar).
#
# Uso (na raiz do projeto):
#   bash scripts/backup_db.sh
#   BACKUP_DIR=/mnt/backups/juneta bash scripts/backup_db.sh
#
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

BACKUP_DIR="${BACKUP_DIR:-$HOME/backups/juneta}"
BACKUP_KEEP="${BACKUP_KEEP:-14}"

# Tudo que este script cria (credenciais e dumps) nasce legível só pelo dono.
umask 077

CNF_FILE=""
PARTIAL_FILE=""

cleanup() {
    if [[ -n "$CNF_FILE" ]]; then
        rm -f -- "$CNF_FILE"
    fi
    if [[ -n "$PARTIAL_FILE" ]]; then
        rm -f -- "$PARTIAL_FILE"
    fi
}

trap cleanup EXIT

fail() {
    echo "Erro no backup: $1" >&2
    exit 1
}

if ! [[ "$BACKUP_KEEP" =~ ^[0-9]+$ ]] || [[ "$BACKUP_KEEP" -lt 1 ]]; then
    fail "BACKUP_KEEP precisa ser um número inteiro maior que zero."
fi

command -v php >/dev/null 2>&1 || fail "php não encontrado no PATH."
command -v gzip >/dev/null 2>&1 || fail "gzip não encontrado no PATH."
[[ -f vendor/autoload.php ]] || fail "vendor/ ausente — rode composer install antes do backup."

CNF_FILE="$(mktemp "${TMPDIR:-/tmp}/juneta-db.XXXXXXXX")" || fail "não foi possível criar o arquivo temporário de credenciais."
chmod 600 "$CNF_FILE"

# O PHP grava as credenciais direto no arquivo; na saída padrão vem só o nome do banco.
set +e
DB_NAME="$(php scripts/db_client_config.php "$CNF_FILE")"
CONFIG_EXIT=$?
set -e

if [[ "$CONFIG_EXIT" -eq 3 ]]; then
    echo "Backup ignorado: a conexão padrão não é MySQL/MariaDB."
    exit 0
fi

if [[ "$CONFIG_EXIT" -ne 0 || -z "$DB_NAME" ]]; then
    fail "não foi possível ler a configuração do banco (scripts/db_client_config.php saiu com ${CONFIG_EXIT})."
fi

DUMP_BIN=""
if command -v mysqldump >/dev/null 2>&1; then
    DUMP_BIN="mysqldump"
elif command -v mariadb-dump >/dev/null 2>&1; then
    DUMP_BIN="mariadb-dump"
else
    fail "mysqldump (ou mariadb-dump) não encontrado no PATH."
fi

mkdir -p -- "$BACKUP_DIR" || fail "não foi possível criar ${BACKUP_DIR}."
chmod 700 "$BACKUP_DIR" 2>/dev/null || true

STAMP="$(date +%Y%m%d-%H%M%S)"
FINAL_FILE="${BACKUP_DIR}/db-${STAMP}.sql.gz"
PARTIAL_FILE="${FINAL_FILE}.partial"

echo "Backup do banco ${DB_NAME} em ${FINAL_FILE}"

# --defaults-extra-file precisa ser a primeira opção. Com pipefail, falha do dump derruba o pipeline.
# --no-tablespaces evita exigir o privilégio PROCESS do usuário da aplicação (MySQL 8).
if ! "$DUMP_BIN" --defaults-extra-file="$CNF_FILE" \
        --single-transaction --quick --no-tablespaces \
        "$DB_NAME" | gzip -c > "$PARTIAL_FILE"; then
    fail "${DUMP_BIN} falhou. Nenhum backup foi gravado."
fi

# As credenciais não são mais necessárias a partir daqui.
rm -f -- "$CNF_FILE"
CNF_FILE=""

[[ -s "$PARTIAL_FILE" ]] || fail "o arquivo de backup ficou vazio."
gzip -t "$PARTIAL_FILE" 2>/dev/null || fail "o arquivo de backup está corrompido (gzip -t falhou)."

# Um gzip de entrada vazia também tem bytes: conferir que o dump chegou ao fim.
# (grep sem -q de propósito: ele lê até o fim e não derruba o tail com SIGPIPE sob pipefail.)
if ! gzip -dc "$PARTIAL_FILE" | tail -n 5 | grep "Dump completed" >/dev/null; then
    fail "o dump não chegou ao fim (marca 'Dump completed' ausente)."
fi

mv -- "$PARTIAL_FILE" "$FINAL_FILE"
PARTIAL_FILE=""

SIZE="$(du -h "$FINAL_FILE" | cut -f1)"
echo "Backup concluído: ${FINAL_FILE} (${SIZE})"

# Retenção: o nome carrega a data, então a ordem alfabética é a ordem cronológica.
shopt -s nullglob
BACKUPS=("$BACKUP_DIR"/db-*.sql.gz)
shopt -u nullglob

TOTAL=${#BACKUPS[@]}
if [[ "$TOTAL" -gt "$BACKUP_KEEP" ]]; then
    REMOVE_COUNT=$((TOTAL - BACKUP_KEEP))
    for old in "${BACKUPS[@]:0:$REMOVE_COUNT}"; do
        rm -f -- "$old"
        echo "Backup antigo removido: ${old}"
    done
fi

exit 0
