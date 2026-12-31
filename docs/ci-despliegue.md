# CI y despliegue

Pipeline en GitHub Actions. Cinco workflows, una composite action y dos scripts.

## Workflows

| Workflow | Se dispara con | Qué hace |
|---|---|---|
| `CI` | PR a `main`/`develop`, push a `main`, **manual**, o invocado por Deploy/Release | 439 tests contra MySQL 5.7 en contenedor |
| `Deploy` | push a `develop`, push de tag `v*`, **manual** | tests + deploy a QA o a PDN |
| `Release` | **manual** sobre `develop` (input `bump`) | tests + deploy QA → crea PR `develop`→`main` titulado `release: vX.Y.Z`. Termina ahí, sin esperar aprobaciones |
| `Publish` | PR `release: v*` mergeado en `main` | aprobación `production` → tag `vX.Y.Z` sobre el merge commit → deploy PDN |
| `Cleanup` | **schedule** domingos 06:00 UTC (01:00 Bogotá) o **manual** | limpia caches, logs viejos, backups históricos y tablas de tracking anónimo en QA y PDN |

El deploy nunca corre si los tests fallan: el job de deploy depende del de tests.
La lógica SSH de deploy vive en la composite action `.github/actions/deploy-env`,
compartida por `Deploy`, `Release` y `Publish`.

## Disparo manual

Desde la UI: **Actions → Deploy → Run workflow**, elegís entorno (`qa` o `pdn`) y la ref
(rama, tag o commit).

Equivalente por CLI:

```bash
# QA con la punta de develop
gh workflow run Deploy -f environment=qa -f ref=develop

# PDN con un tag concreto (pide aprobacion del environment production)
gh workflow run Deploy -f environment=pdn -f ref=v1.0.0

# Solo los tests, sin desplegar
gh workflow run CI
```

Para ver el estado:

```bash
gh run list --limit 5
gh run watch            # sigue el ultimo run
```

## Flujo normal

```
feature/* --PR--> develop --push--> tests + Deploy QA
develop  --Release (bump)--> tests + Deploy QA -> PR develop->main (release: vX.Y.Z)
PR revisado y mergeado en main --> Publish: aprobacion production -> tag vX.Y.Z + Deploy PDN
```

Alternativa manual (fallback): mergear `develop` a `main` con un PR y pushear un tag
`vX.Y.Z` sobre `main`, que dispara `Deploy` con tests + deploy PDN.

## Release (patch / minor / major)

Prepara el release pero **no publica**. Desde la UI: **Actions → Release → Run workflow**,
rama **`develop`**, y elegís `bump` (`patch`, `minor` o `major`). Por CLI:

```bash
gh workflow run Release --ref develop -f bump=patch
```

La version se calcula desde el ultimo tag `v*` (semver): con `v1.0.0`, `patch` da
`v1.0.1`, `minor` da `v1.1.0` y `major` da `v2.0.0`. Si el tag ya existe, falla.
Tiene que haber commits en `develop` que no esten en `main` (si no, no hay nada que
liberar y el job `open-pr` falla con un mensaje explicito).

Jobs:

1. `guard`: exige que el run sea sobre `develop`.
2. `tests`: llama a `ci.yml`.
3. `qa`: despliega el commit testeado en QA con su healthcheck. Si falla, **no se crea el PR**.
4. `open-pr`: calcula la version y crea (o reutiliza) el PR `develop`→`main` con título
   `release: vX.Y.Z`.

El run termina al crear el PR. El PR se revisa y mergea cuando se quiera, sin dejar un
run colgado esperando aprobaciones.

## Publish

Se dispara solo cuando se mergea en `main` un PR con título `release: vX.Y.Z` (mismo
repo). El job usa `environment: production`: queda esperando aprobación humana. Al
aprobarse, valida que el merge commit esté en `main` y que el tag no exista (si ya existe
sobre el mismo commit, continúa), crea el tag anotado `vX.Y.Z` sobre el merge commit, lo
pushea y despliega PDN con `deploy.sh`, con healthcheck final.

Nota: los eventos generados con `GITHUB_TOKEN` (merge, push de tag) **no disparan otros
workflows**. Por eso `Publish` hace el deploy a PDN en el mismo run en vez de esperar a
`Deploy` por el push del tag. El tag queda igual en el repo para trazabilidad y `Deploy`
sigue funcionando cuando el tag se pushea a mano.

`release.yml` y `publish.yml` tienen que existir en `main` (rama por defecto) para
aparecer en la UI / para que el evento `pull_request` los dispare; el dispatch de
`Release` siempre se hace sobre `develop`.

## Cleanup semanal

Corre en el servidor con `bin/cleanup.sh`, streameado por SSH igual que el deploy.
Limpia lo que se acumuló hasta llenar el disco (ver incidente de logs/backups):

- Cachés de npm y Composer (se regeneran solos).
- Archivos de `tmp/analog`, `awstats` y `webalizer` con más de 14 días, y sesiones
  `sess_*` con más de 7 días.
- `deploy_backups/`: deja solo el `*_latest.sql.gz` de cada entorno; saca cualquier
  backup con timestamp viejo. `qa_backup/` mantiene los 7 diarios de su script y
  `pdn_backup/` descarta dumps de más de 30 días.
- Logs `laravel-*.log` de más de 30 días y `legado-*.log.gz` de más de 90. Si
  aparece un `laravel.log` sin rotar de más de 10 MB, lo elimina (salvaguarda contra
  el logger de emergencia).
- Vacía `anonymous_users` y `activities_anonymous_users` (tablas de tracking que
  escribe `TrackAnonymousUser` y que ningún código lee).
- Refresca la caché de uso de MySQL de cPanel creando y borrando una base temporal
  vacía, para que el panel muestre el tamaño real.
- Si después de limpiar quedan menos de 200 MB libres de cuota, el job falla para
  que GitHub notifique.

Se puede correr a mano con:

```bash
gh workflow run Cleanup
```

## Que hace bin/deploy.sh

Corre en el servidor, streameado por SSH (`ssh host 'bash -s -- <env> <sha>' < bin/deploy.sh`),
asi que siempre ejecuta la version del repo que se esta desplegando.

1. `flock` por entorno: nunca dos deploys en paralelo.
2. **Backup de la base** con `mysqldump` gzip. Si el backup falla, aborta antes de tocar codigo.
   Genera un unico `db_<base>_latest.sql.gz` por entorno y pisa el anterior (sin historico).
3. `php artisan down`.
4. `git checkout --force <sha>`, preservando `public/.htaccess` (handler de PHP de cPanel).
5. `composer install --no-dev --optimize-autoloader` (reintenta con
   `--ignore-platform-req=ext-fileinfo` si el CLI no tiene la extension).
6. Ajusta `APP_URL`, `LOG_CHANNEL=daily`, `LOG_LEVEL` (qa: warning, pdn: error) y fuerza
   `ANALYTICS_ENABLED=true`.
7. `migrate --force`.
8. `config:cache`, `route:cache`, `view:cache`.
9. `php artisan up` y **healthcheck** de `/`, `/login`, `/api/home`, `/api/packs`. Ademas verifica
   que la config efectiva tenga `analytics.enabled = true`, que el canal de log configurado
   (`LOG_CHANNEL=daily`) exista en `config/logging.php` y que `POST /api/ads/impression` con
   `Origin` de `onlysfree.com` y `www.onlysfree.com` devuelva `422` (origen aceptado; el payload
   invalido no escribe). Un `403`, un flag apagado o un canal de log inexistente cuentan como falla.
10. Si el healthcheck falla: vuelve al commit anterior, limpia caches y sale con error.

## Secrets

| Secret | Valor |
|---|---|
| `DEPLOY_KEY` | clave privada ed25519 dedicada (`github-actions-portaldepost`) |
| `SSH_HOST` | `server37.rootservers.co` |
| `SSH_PORT` | `21414` |
| `SSH_USER` | `onlysfre` |
| `SSH_KNOWN_HOSTS` | salida de `ssh-keyscan -p 21414` |

La clave publica vive en `~/.ssh/authorized_keys` del usuario de cPanel. Para revocarla:
borrar esa linea y regenerar el secret.

## Environments

`production` tiene **required reviewers**: tanto el job `pdn` de `Deploy` como el job
`publish` de `Publish` quedan esperando aprobacion humana en la UI de GitHub.

## Limitaciones conocidas

- No hay rollback de la base automatico: el dump queda en
  `~/deploy_backups/<env>/` por si hay que restaurar a mano.
- `artisan down` no protege a quien ya tiene una request en vuelo.
- El deploy es sincronico, sin colas: si una migracion tarda, la ventana de
  mantenimiento se alarga.
