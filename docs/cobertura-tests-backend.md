# Cobertura de pruebas del backend

Matriz de trazabilidad entre rutas/clases activas y sus pruebas automaticas.
Mantenerla actualizada cuando se agregue o cambie una ruta, un controlador o un
servicio.

## Como correr las pruebas

```bash
# suite completa (necesita MySQL de tests, ver docker-compose.yml)
docker compose exec -T app php vendor/bin/phpunit --colors=never

# con cobertura (requiere PCOV o Xdebug)
docker compose exec -T app php vendor/bin/phpunit --colors=never
php bin/verify-coverage.php build/coverage/clover.xml 85

# contrato HTTP de la API publica (Playwright, sin navegador)
cd api-tests && API_BASE_URL=http://localhost/api npm test
```

## Cobertura medida

- Gate en CI: `coverage: pcov` + `php bin/verify-coverage.php build/coverage/clover.xml` con `COVERAGE_MIN=85`.
- Ultima medicion local (PHP 7.4.33 + PCOV 1.0.12, MySQL 5.7): **92.08% de lineas (2546/2765)**, 546 tests, 1 skipped.
- El reporte se publica como artifact `coverage-report` en el job `tests`.

## Rutas web

| Metodo | Ruta | Accion | Test |
|---|---|---|---|
| GET | `/` | IndexController@index | `tests/Feature/Analytics/PublicPagesTest.php`, `tests/Feature/Legacy/TrackAnonymousUserTest.php` |
| GET | `/content/{id}` | ProductoClientCntroller@show | `tests/Feature/Publicacion/CoreRegressionTest.php`, `tests/Feature/Legacy/ContentRedirectTest.php`, `tests/Feature/Analytics/CaptureVisitTest.php` |
| GET | `/redirect/{url}` | ProductoClientCntroller@Redirect | `tests/Feature/Legacy/ContentRedirectTest.php`, `tests/Feature/Analytics/LegacyCounterTest.php` |
| GET | `/redirection/{url}` | ProductoClientCntroller@RedirectName | `tests/Feature/Legacy/ContentRedirectTest.php`, `tests/Feature/Analytics/LegacyCounterTest.php` |
| GET | `/PPV` | PPV@index | `tests/Feature/Legacy/PPVWebTest.php` (skip DEUDA-03) |
| GET | `/PPV/{id}` | PPV@show | `tests/Feature/Legacy/PPVWebTest.php` |
| GET | `/search/{work}` | PPV@search | `tests/Feature/Legacy/WebSearchTest.php` |
| GET | `/login` | Closure login | `tests/Feature/Auth/LoginTest.php` |
| POST | `/login` | LoginController@login | `tests/Feature/Auth/LoginTest.php` |
| GET | `/logout` | Closure logout | `tests/Feature/Auth/LoginTest.php` |
| GET | `/ads/{campaign_key}` | AdClickController@redirect | `tests/Feature/Ads/ClickTest.php`, `tests/Feature/Ads/AdTrackingThrottleTest.php` |
| GET | `/publicity/{key}` | AdClickController@legacy | `tests/Feature/Ads/ClickTest.php` |

### Admin (grupo middleware `logeado`)

Sin sesion -> `/logout`: `tests/Feature/Auth/LogeadoMiddlewareTest.php`, `tests/Feature/Analytics/AdminRegressionTest.php`.

| Ruta | Accion | Test |
|---|---|---|
| `admin` (index/store/create/show/edit/update/destroy) | AdminController | `tests/Feature/Admin/UsuarioAdminTest.php` |
| `admin/categoria` (resource completo) | CategoriaController | `tests/Feature/Admin/CategoriaAdminTest.php` |
| `admin/stream` (resource + upload/uploadFile) | StreamController | `tests/Feature/Admin/StreamAdminTest.php` |
| `admin/producto` (resource + upload/uploadFile) | ProductoController | `tests/Feature/Admin/ProductoAdminTest.php`, `tests/Feature/Publicacion/CoreRegressionTest.php` |
| `admin/graficas` (resource; metodos stub) | GraficaController | `tests/Feature/Admin/GraficaAdminTest.php` |
| `admin/analitica`, `admin/analitica/metricas` | AnaliticaController | `tests/Feature/Analytics/AdminPanelTest.php`, `tests/Feature/Analytics/MetricsEndpointTest.php` |
| `admin/canales/*` | CanalController | `tests/Feature/Publicacion/CanalCrudTest.php`, `tests/Feature/Publicacion/CanalAdminViewTest.php` |
| `admin/publicaciones`, `admin/publicaciones/ajustes`, `admin/publicaciones/{id}/reintentar` | PublicacionController, AjustePublicacionController | `tests/Feature/Publicacion/EntregasAdminTest.php`, `tests/Feature/Publicacion/AjustesTest.php`, `tests/Feature/Publicacion/EntregasConfirmacionTest.php` |
| `admin/placements`, `admin/placements/{key}` | AdPlacementController | `tests/Feature/Ads/AdminPlacementTest.php` |
| `admin/publicidad`, `admin/publicidad/metrics`, `admin/publicidad/*` | AdCreativeController, AdMetricsController | `tests/Feature/Ads/AdminCreativeIndexTest.php`, `tests/Feature/Ads/AdminCreativeTest.php`, `tests/Feature/Ads/AdminMetricsTest.php` |

## Rutas API

| Metodo | Ruta | Accion | Test |
|---|---|---|---|
| GET | `/api/home` | IndexApiController@index | `tests/Feature/Analytics/ApiRegressionTest.php`, `tests/Feature/Api/PlacementsTest.php` |
| GET | `/api/search` | IndexApiController@search | `tests/Feature/Api/SearchApiTest.php` |
| GET | `/api/tag/search` | IndexApiController@searchByTag | `tests/Feature/Api/SearchApiTest.php` |
| GET | `/api/banners`, `/api/packs`, `/api/tags`, `/api/hot`, `/api/popular` | ProductoDataController, ProductoDataController | `tests/Feature/Analytics/ApiRegressionTest.php`, `tests/Feature/Analytics/PublicRankingContractTest.php` |
| GET | `/api/ppv` | PPVApiController@index | `tests/Feature/Api/PpvApiTest.php` |
| GET | `/api/ppv/{id}` | PPVApiController@show | `tests/Feature/Api/PpvApiTest.php` |
| GET | `/api/registrarVisita/{id}` | PPV@RegisterVisit | `tests/Feature/Api/PpvApiTest.php` |
| GET | `/api/model/{id}` | ProductoClientApiController@show | `tests/Feature/Analytics/CaptureVisitTest.php`, `tests/Feature/Analytics/ApiRegressionTest.php` |
| GET | `/api/model/redirect/id/{id}`, `/name/{name}` | ProductoClientApiController | `tests/Feature/Api/ModelRedirectApiTest.php` |
| GET | `/api/placements/{key}` | PlacementController@show | `tests/Feature/Api/PlacementsTest.php` |
| POST | `/api/ads/impression` | ImpressionController@store | `tests/Feature/Ads/ImpressionTest.php`, `tests/Feature/Ads/AdTrackingThrottleTest.php` |
| GET | `/api/publicity/image/{key}` | PublicityImageController@show | `tests/Feature/Ads/ClickTest.php` |
| GET | `/api/infiniteScroll`, `/api/infiniteScrollStream` | Closure HTML | `tests/Feature/Api/InfiniteScrollTest.php` |
| GET | `/api/grafica`, `/api/TazaDeConvercion`, `/api/VisitsVsClicks` | GraficaApiController | `tests/Feature/Analytics/AdminRegressionTest.php` |

## Clases de aplicacion

| Clase | Test |
|---|---|
| `LoginController`, `AuthService` | `tests/Feature/Auth/LoginTest.php`, `tests/Unit/Legacy/AuthServiceTest.php` |
| `Logeado` | `tests/Feature/Auth/LogeadoMiddlewareTest.php` |
| `TrackAnonymousUser` | `tests/Feature/Legacy/TrackAnonymousUserTest.php` |
| `VerifyAdOrigin`, `ImpressionController`, `AdClickController` | `tests/Feature/Ads/ImpressionTest.php`, `ClickTest.php` |
| `ProductoController`, `StreamController`, `CategoriaController`, `AdminController`, `GraficaController` | `tests/Feature/Admin/*` |
| `PPVService`, `ProductoClientService`, `ProductoService`, `TagService`, `PublicityService` | `tests/Unit/Legacy/*` |
| `PPV`, `PPVService`, `ProductoClientCntroller` | `tests/Feature/Legacy/*`, `tests/Feature/Api/PpvApiTest.php` |
| `Producto`, `Stream`, `Categoria`, `VisitPost`, `VisitStream`, `LogVisit`, `LogVisitStream` | `tests/Unit/Legacy/ModelosLegacyTest.php` |
| `PostRankingService`, `PostAnalyticsService`, `PostMetricsService`, `AnalyticsTimeService` | `tests/Unit/Analytics/*`, `tests/Feature/Analytics/*` |
| `AdService`, `AdMetricsService` | `tests/Unit/Ads/AdSelectionTest.php`, `tests/Feature/Ads/*` |
| Comandos `ads:purge-clicks`, `analytics:*`, `productos:procesar`, `publicaciones:probar` | `tests/Feature/Ads/PurgeAdClicksTest.php`, `tests/Feature/Analytics/{BackfillVisits,DriftCheck,PurgeEvents}Test.php`, `tests/Feature/Publicacion/{Comando,ProbarPublicacion,Schedule}Test.php` |
| `AdPlacement`, `AdCreative`, `AdClick`, `AdStatDaily`, `PostClick`, `PostStatDaily`, `PostVisitIdentity` | `tests/Feature/Ads/*`, `tests/Feature/Analytics/*` |
| `EsperaReal`, `RedirectIfAuthenticated`, `BroadcastServiceProvider` | framework/entorno; sin logica de negocio propia |

## Exclusiones de cobertura (configuradas en `phpunit.xml`)

Dead code no ruteado o scaffolding sin logica de negocio:

- `app/Http/Controllers/Auth/*` (ForgotPassword, Login, Register, ResetPassword: scaffolding Laravel)
- `app/Http/Controllers/Api/AuthApiController.php` (sin ruta)
- `app/Http/Controllers/Api/PublicityApiController.php` (sin ruta)
- `app/Http/Controllers/PublicityController.php` (sin ruta; `/publicity/{key}` usa `AdClickController@legacy`)
- `app/Http/Controllers/AutoController.php` (vacio, sin ruta)
- `app/Http/Controllers/ConfigPublicityController.php` (vacio, sin ruta)

Metodos sin ruta dentro de clases activas:

- `PPVApiController::registerVisit()` y `PPVApiController::search()` (no declarados en `routes/api.php`; se cubren por cobertura global, no tienen test directo).

## Deuda y bugs conocidos (caracterizados)

| ID | Caso | Tratamiento actual |
|---|---|---|
| DEUDA-02 | `/content/{slug}` sirve productos con `estado=0` | `ContentRedirectTest` fija el comportamiento actual; actualizar si se corrige |
| DEUDA-03 | `GET /PPV` responde 500 por pasar un paginator a la vista | `PPVWebTest::test_listado_ppv_web_queda_pendiente_por_deuda_03` con `markTestSkipped`; activar al corregir |
| Nuevo (legacy admin) | `GET /admin/stream/{id}` responde 500: la vista accede a `$stream->categoria`, relacion que `Stream` no define | `StreamAdminTest::test_show_rende_view_legacy_con_bug_conocido` fija el 500; actualizar al corregir |

## Contrato OpenAPI

`docs/openapi.yaml` es la fuente del contrato publico consumido por el front;
`api-tests/` (Playwright, job `api-tests` del CI) lo valida contra la API real.
Si un test PHPUnit revela una divergencia de shape, actualizar el contrato en el
mismo cambio.
