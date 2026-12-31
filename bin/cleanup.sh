#!/usr/bin/env bash
#
# Limpieza periodica del servidor (QA + PDN). La ejecuta el workflow Cleanup
# por SSH, con el script streameado desde el repo:
#
#   ssh host 'bash -s -- all' < bin/cleanup.sh
#
# Solo borra caches, logs viejos, backups historicos y las tablas de tracking
# anonimo que ningun codigo lee. No toca codigo, .env, uploads ni la ultima
# copia de la base de cada entorno.
#
set -uo pipefail

ENV_NAME="${1:-all}"
HOME_DIR=/home/onlysfre
case "$ENV_NAME" in
  all|qa|pdn) ;;
  *) echo "uso: cleanup.sh [all|qa|pdn]" >&2; exit 2 ;;
esac

log() { printf '[%s] %s\n' "$(date '+%F %T')" "$*"; }

APPS=()
if [ "$ENV_NAME" = "all" ] || [ "$ENV_NAME" = "pdn" ]; then
  APPS+=("$HOME_DIR/admin.laravel.onlysfree.com")
fi
if [ "$ENV_NAME" = "all" ] || [ "$ENV_NAME" = "qa" ]; then
  APPS+=("$HOME_DIR/test.laravel.onlysfree.com")
fi

# --- caches de herramientas (se regeneran solos) ---
rm -rf "$HOME_DIR/.npm/_cacache" "$HOME_DIR/.npm/_logs" 2>/dev/null || true
rm -rf "$HOME_DIR/.cache/composer" "$HOME_DIR/.composer/cache" 2>/dev/null || true

# --- caches viejos de estadisticas de cPanel y sesiones huerfanas ---
for rel in tmp/analog tmp/awstats tmp/webalizer tmp/webalizerftp; do
  dir="$HOME_DIR/$rel"
  [ -d "$dir" ] || continue
  find "$dir" -type f -mtime +14 -delete 2>/dev/null || true
done
find "$HOME_DIR/tmp" -maxdepth 1 -type f -name 'sess_*' -mtime +7 -delete 2>/dev/null || true

# --- backups de deploy: solo el ultimo (_latest) por entorno ---
for env_dir in "$HOME_DIR/deploy_backups/pdn" "$HOME_DIR/deploy_backups/qa"; do
  [ -d "$env_dir" ] || continue
  find "$env_dir" -maxdepth 1 -type f -name 'db_*.sql.gz' ! -name '*_latest.sql.gz' -delete 2>/dev/null || true
  find "$env_dir" -maxdepth 1 -type f -name '*.tmp' -mtime +1 -delete 2>/dev/null || true
done
# La copia diaria de QA conserva los 7 mas recientes (igual que backup_qa.sh).
if [ -d "$HOME_DIR/qa_backup" ]; then
  ls -1t "$HOME_DIR/qa_backup"/db_*.sql.gz 2>/dev/null | tail -n +8 | xargs -r rm -f 2>/dev/null || true
fi
# Backups manuales viejos de pdn_backup.
find "$HOME_DIR/pdn_backup" -maxdepth 1 -type f -name 'db_*.sql.gz' -mtime +30 -delete 2>/dev/null || true

# --- por aplicacion: logs viejos y tablas de tracking anonimo ---
for app in "${APPS[@]}"; do
  [ -d "$app" ] || continue
  log "limpiando $app"

  logs_dir="$app/storage/logs"
  if [ -d "$logs_dir" ]; then
    find "$logs_dir" -maxdepth 1 -type f -name 'laravel-*.log' -mtime +30 -delete 2>/dev/null || true
    find "$logs_dir" -maxdepth 1 -type f -name 'legado-laravel-*.log.gz' -mtime +90 -delete 2>/dev/null || true

    # Resguardo: si alguna vez vuelve a escribirse en el laravel.log sin rotar
    # (logger de emergencia), se descarta cuando pasa de 10 MB.
    if [ -f "$logs_dir/laravel.log" ]; then
      size=$(stat -c '%s' "$logs_dir/laravel.log" 2>/dev/null || echo 0)
      if [ "$size" -gt 10485760 ]; then
        rm -f "$logs_dir/laravel.log"
        log "aviso: eliminado $logs_dir/laravel.log ($size bytes) por estar sin rotar"
      fi
    fi
  fi

  # TrackAnonymousUser escribe estas dos tablas en cada request web y ningun
  # codigo las lee. Se vacian para que no vuelvan a acumular cientos de MB.
  if [ -f "$app/artisan" ]; then
    ( cd "$app" && php -r '
      require "vendor/autoload.php";
      $app = require "bootstrap/app.php";
      $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
      foreach (["activities_anonymous_users", "anonymous_users"] as $table) {
          try { \Illuminate\Support\Facades\DB::statement("TRUNCATE TABLE `$table`"); }
          catch (\Throwable $e) {}
      }
    ' ) 2>/dev/null || log "aviso: no se pudieron vaciar las tablas de tracking en $app"
  fi
done

# --- refrescar la cache de uso de MySQL de cPanel (crear y borrar base vacia) ---
if command -v uapi >/dev/null 2>&1; then
  TMP_DB="onlysfre_cleanup_tmp_$(date +%s)"
  if uapi --output=json Mysql create_database name="$TMP_DB" >/dev/null 2>&1; then
    uapi --output=json Mysql delete_database name="$TMP_DB" >/dev/null 2>&1 || true
  fi
fi

# --- reporte y alerta si la cuota queda demasiado ajustada ---
log "tamano home: $(du -sh "$HOME_DIR" 2>/dev/null | cut -f1)"
for app in "${APPS[@]}"; do
  [ -d "$app/storage/logs" ] && log "logs $(basename "$app"): $(du -sh "$app/storage/logs" 2>/dev/null | cut -f1)"
done

REMAIN=""
if command -v uapi >/dev/null 2>&1; then
  QUOTA_JSON=$(uapi --output=json Quota get_quota_info 2>/dev/null || true)
  if [ -n "$QUOTA_JSON" ]; then
    USED=$(printf '%s' "$QUOTA_JSON" | php -r '$d=json_decode(stream_get_contents(STDIN), true); echo $d["result"]["data"]["megabytes_used"] ?? "";' 2>/dev/null)
    REMAIN=$(printf '%s' "$QUOTA_JSON" | php -r '$d=json_decode(stream_get_contents(STDIN), true); echo $d["result"]["data"]["megabytes_remain"] ?? "";' 2>/dev/null)
    LIMIT=$(printf '%s' "$QUOTA_JSON" | php -r '$d=json_decode(stream_get_contents(STDIN), true); echo $d["result"]["data"]["megabyte_limit"] ?? "";' 2>/dev/null)
    log "cuota: ${USED} MB usados / ${LIMIT} MB (quedan ${REMAIN} MB)"
  fi
fi

if [ -n "$REMAIN" ]; then
  if ! php -r 'exit(((float) $argv[1] < 200) ? 1 : 0);' "$REMAIN" 2>/dev/null; then
    echo "ERROR: quedan menos de 200 MB libres en la cuenta; revisar disco" >&2
    exit 1
  fi
fi

log "limpieza ok"
