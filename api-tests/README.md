# api-tests — pruebas de contrato de la API

Proyecto Playwright (sin navegador) que valida las respuestas reales de la API
contra [`docs/openapi.yaml`](../docs/openapi.yaml).

## Qué cubre

- Catálogo: `/home`, `/banners`, `/hot`, `/popular`, `/packs`, `/tags`
- Búsqueda: `/search`, `/tag/search`
- PPV / Model: `/ppv`, `/ppv/{id}`, `/model/{id}`, `/model/redirect/id/{id}`
- Publicidad: `/placements/{key}` y los códigos de `/ads/impression`
  (403 sin Origin, 422 payload inválido, 204 con creatividad inexistente)
- Legacy: `/publicity/image/{key}` 404

Cada respuesta se valida con `openapi-response-validator` usando el schema del
`openapi.yaml`: si el backend cambia un campo o un tipo, el test se pone rojo.
Si tocás `routes/api.php`, actualizá también el `openapi.yaml` y, si
corresponde, el test.

## Cómo correrlas

```bash
cd api-tests
npm ci
npm run typecheck

# contra el stack local (docker-compose, puerto 80)
npm test

# contra artisan serve
API_BASE_URL=http://127.0.0.1:8000/api npm test

# contra QA
API_BASE_URL=https://test.onlysfree.com/api npm test
```

Los tests no requieren `npx playwright install`: usan solo el fixture
`request`, no abren navegador.

## Cuidados

- `/model/{id}` registra una visita real en la base y `/ads/impression` cuenta
  como beacon válido. Corré la suite contra **local o QA**, nunca contra
  producción.
- La API tiene throttle compartido (60 req/min por IP); no corras la suite en
  loop seguido contra QA o vas a ver 429 (que es el comportamiento correcto
  del backend, no un fallo del contrato).

## CI

El job `api-tests` de `.github/workflows/ci.yml` levanta MySQL + la API con
`php artisan serve`, migra `laravel_test` y ejecuta esta suite en cada PR.
