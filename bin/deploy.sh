#!/usr/bin/env bash
#
# Despliegue de portalDePost por entorno.
# Se ejecuta por SSH con el script streamado desde el repo:
#
#   ssh host 'bash -s -- qa <sha>' < bin/deploy.sh
#
# Hace backup de la base antes de tocar codigo, resguarda public/.htaccess
# (handler de PHP generado por cPanel), migra, cachea y verifica con
# healthcheck. Si el healthcheck falla, vuelve al commit anterior.
#
set -euo pipefail

ENV_NAME="${1:-}"
REF="${2:-}"

if [ -z "$ENV_NAME" ] || [ -z "$REF" ]; then
  echo "uso: deploy.sh <qa|pdn> <ref>"
  exit 2
fi

case "$ENV_NAME" in
  qa)
    APP=/home/onlysfre/test.laravel.onlysfree.com
    BASE=https://test.onlysfree.com
    LOG_LEVEL_VALUE=warning
    ;;
  pdn)
    APP=/home/onlysfre/admin.laravel.onlysfree.com
    BASE=https://admin.onlysfree.com
    LOG_LEVEL_VALUE=error
    ;;
  *)
    echo "ERROR: entorno desconocido: $ENV_NAME"
    exit 2
    ;;
esac

# La captura de analitica de publicaciones queda encendida en los entornos
# desplegados; el default del codigo es false y deja el panel en cero.
ANALYTICS_ENABLED_VALUE=true

BACKUP_DIR=/home/onlysfre/deploy_backups/$ENV_NAME
LOCK=/home/onlysfre/.deploy-$ENV_NAME.lock
COMPOSER=/opt/cpanel/composer/bin/composer
mkdir -p "$BACKUP_DIR"

log() { printf '[%s] %s\n' "$(date '+%H:%M:%S')" "$*"; }

rollback() {
  log "HEALTHCHECK FALLIDO -> rollback a $PREV"
  php artisan down >/dev/null 2>&1 || true
  git -c advice.detachedHead=false checkout --force "$PREV" >/dev/null 2>&1 || true
  php -d memory_limit=512M "$COMPOSER" install --no-dev --optimize-autoloader \
      --no-interaction --no-progress --ignore-platform-req=ext-fileinfo >/dev/null 2>&1 || true
  php artisan config:clear >/dev/null 2>&1 || true
  php artisan route:clear  >/dev/null 2>&1 || true
  php artisan view:clear   >/dev/null 2>&1 || true
  php artisan up >/dev/null 2>&1 || true
  echo "ROLLBACK COMPLETADO a $PREV"
}

exec 9>"$LOCK"
if ! flock -n 9; then
  echo "ERROR: ya hay un despliegue en curso para $ENV_NAME"
  exit 3
fi

cd "$APP"

PREV=$(git rev-parse HEAD)
log "entorno=$ENV_NAME ref=$REF commit_actual=$PREV"

log "fetch"
if ! git fetch --prune origin --tags >/dev/null 2>&1; then
  echo "ERROR: fallo git fetch"
  exit 1
fi

# Un nombre de rama tiene que resolverse contra el remoto, no contra la rama
# local del servidor (que queda congelada en el ultimo deploy). Para un sha o
# un tag, origin/<ref> no existe y se usa la ref tal cual.
if git rev-parse --verify --quiet "origin/$REF^{commit}" >/dev/null 2>&1; then
  COMMIT=$(git rev-parse "origin/$REF^{commit}")
elif COMMIT=$(git rev-parse --verify --quiet "$REF^{commit}"); then
  :
else
  echo "ERROR: ref inexistente: $REF"
  exit 1
fi
if [ "$COMMIT" = "$PREV" ]; then
  log "ADVERTENCIA: el commit ya estaba desplegado; se continua igual"
fi

# --- backup de la base antes de cualquier cambio ---
getval() { grep -m1 "^$1=" .env | cut -d= -f2- | sed -e 's/^"//' -e 's/"$//' -e "s/^'//" -e "s/'$//"; }
DBH=$(getval DB_HOST); DBN=$(getval DB_DATABASE); DBU=$(getval DB_USERNAME); DBP=$(getval DB_PASSWORD)
DUMP="$BACKUP_DIR/db_${DBN}_latest.sql.gz"
TMP_DUMP="${DUMP}.tmp"
log "backup de la base $DBN"
if mysqldump -h"$DBH" -u"$DBU" -p"$DBP" --single-transaction --quick --skip-lock-tables "$DBN" 2>/dev/null | gzip > "$TMP_DUMP"; then
  mv -f "$TMP_DUMP" "$DUMP"
  # Un solo backup por entorno: no se guarda historico.
  find "$BACKUP_DIR" -maxdepth 1 -type f -name 'db_*.sql.gz' ! -name "$(basename "$DUMP")" -delete
  log "backup ok: $(basename "$DUMP") ($(du -h "$DUMP" | cut -f1))"
else
  echo "ERROR: fallo el backup de la base; se aborta antes de tocar codigo"
  rm -f "$TMP_DUMP"
  exit 1
fi

# pase lo que pase, el sitio no queda en mantenimiento
trap 'cd "$APP" 2>/dev/null && php artisan up >/dev/null 2>&1 || true' EXIT

log "modo mantenimiento"
php artisan down >/dev/null 2>&1 || true

log "actualizando codigo a $COMMIT"
cp public/.htaccess "/tmp/htaccess.$ENV_NAME.bak" 2>/dev/null || true
git checkout -- public/.htaccess 2>/dev/null || true
git -c advice.detachedHead=false checkout --force "$COMMIT" >/dev/null 2>&1
cp "/tmp/htaccess.$ENV_NAME.bak" public/.htaccess 2>/dev/null || true

log "dependencias"
if ! php -d memory_limit=512M "$COMPOSER" install --no-dev --optimize-autoloader \
      --no-interaction --no-progress >"/tmp/composer.$ENV_NAME.log" 2>&1; then
  log "composer fallo; reintento ignorando ext-fileinfo"
  php -d memory_limit=512M "$COMPOSER" install --no-dev --optimize-autoloader \
      --no-interaction --no-progress --ignore-platform-req=ext-fileinfo \
      >>"/tmp/composer.$ENV_NAME.log" 2>&1 || {
        echo "ERROR: composer install"; tail -20 "/tmp/composer.$ENV_NAME.log"; exit 1;
      }
fi
tail -2 "/tmp/composer.$ENV_NAME.log" || true

log "configuracion de .env"
cp .env .env.deploy.bak
sed -i "s|^APP_URL=.*|APP_URL=$BASE|" .env
if grep -q '^LOG_CHANNEL=' .env; then sed -i 's|^LOG_CHANNEL=.*|LOG_CHANNEL=daily|' .env; else printf '\nLOG_CHANNEL=daily' >> .env; fi
if grep -q '^LOG_LEVEL=' .env; then sed -i "s|^LOG_LEVEL=.*|LOG_LEVEL=$LOG_LEVEL_VALUE|" .env; else printf '\nLOG_LEVEL=%s' "$LOG_LEVEL_VALUE" >> .env; fi
grep -q '^LOG_DAILY_DAYS=' .env || printf '\nLOG_DAILY_DAYS=14' >> .env
if grep -q '^ANALYTICS_ENABLED=' .env; then
  sed -i "s|^ANALYTICS_ENABLED=.*|ANALYTICS_ENABLED=$ANALYTICS_ENABLED_VALUE|" .env
else
  printf '\nANALYTICS_ENABLED=%s' "$ANALYTICS_ENABLED_VALUE" >> .env
fi
[ -n "$(tail -c1 .env)" ] && printf '\n' >> .env

log "migraciones"
php artisan migrate --force --no-interaction

log "caches"
php artisan config:cache >/dev/null
php artisan route:cache  >/dev/null
php artisan view:cache   >/dev/null

log "saliendo de mantenimiento"
php artisan up >/dev/null 2>&1 || true

log "healthcheck"
FAIL=0
for path in / /login /api/home /api/packs; do
  CODE=$(curl -s -o /dev/null -m 20 -w '%{http_code}' "$BASE$path" || echo 000)
  printf '   %-12s %s\n' "$path" "$CODE"
  [ "$CODE" = "200" ] || FAIL=1
done

# La config efectiva tiene que quedar con la captura encendida: config:cache
# podria haber tomado un valor viejo del .env.
ANALYTICS_FLAG=$(php -r 'require "vendor/autoload.php"; $app = require "bootstrap/app.php"; $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo config("analytics.enabled") ? "1" : "0";' 2>/dev/null || echo 0)
printf '   %-24s %s\n' "analytics.enabled" "$ANALYTICS_FLAG"
[ "$ANALYTICS_FLAG" = "1" ] || FAIL=1

# El canal de log configurado (LOG_CHANNEL=daily) tiene que existir. Si no,
# Laravel usa el logger de emergencia, escribe en laravel.log sin rotar y
# termina llenando el disco.
LOG_CHANNEL_FLAG=$(php -r 'require "vendor/autoload.php"; $app = require "bootstrap/app.php"; $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap(); $name = config("logging.default"); $channel = config("logging.channels.".$name); echo (is_array($channel) && ! empty($channel["driver"])) ? "1" : "0";' 2>/dev/null || echo 0)
printf '   %-24s %s\n' "logging.channel" "$LOG_CHANNEL_FLAG"
[ "$LOG_CHANNEL_FLAG" = "1" ] || FAIL=1

# Beacon de publicidad: con Origin del front y payload invalido tiene que
# responder 422 (el origen pasa el middleware y el controlador valida). 403
# significa que allowed_origins no llego a la config: el beacon real se
# rechaza y las impresiones quedan en cero. El payload invalido no escribe.
for origin in https://onlysfree.com https://www.onlysfree.com; do
  CODE=$(curl -s -o /dev/null -m 20 -w '%{http_code}' -X POST "$BASE/api/ads/impression" \
    -H "Origin: $origin" \
    -H 'Content-Type: application/json' \
    -H 'User-Agent: Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Safari/537.36' \
    -d '{}' || echo 000)
  printf '   %-24s %s\n' "beacon $origin" "$CODE"
  [ "$CODE" = "422" ] || FAIL=1
done

if [ "$FAIL" -ne 0 ]; then
  rollback
  exit 1
fi

echo "$COMMIT" > "$BACKUP_DIR/last_success.txt"
echo "$PREV"   > "$BACKUP_DIR/last_previous.txt"
log "deploy ok: $COMMIT en $BASE"
