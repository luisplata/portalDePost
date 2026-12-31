import { test, expect } from '@playwright/test';
import { API_ORIGIN, apiUrl, expectContract } from '../helpers/contract';

/**
 * Pruebas de contrato de la API pública de portalDePost.
 *
 * Solo lectura + beacons inocuos (creatividades inexistentes): se pueden
 * correr contra local, QA o cualquier ambiente sin ensuciar datos.
 */

const BROWSER_UA =
  'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 ' +
  '(KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36';

test.describe('Catálogo', () => {
  test('GET /home devuelve el homepage completo', async ({ request }) => {
    const res = await request.get(apiUrl('/home'));
    const body = await expectContract(res, '/home', 'get', 200);

    expect(Array.isArray(body.banners)).toBe(true);
    expect(Array.isArray(body.hot)).toBe(true);
    expect(Array.isArray(body.popular)).toBe(true);
    expect(body.packs).toHaveProperty('data');
    expect(body.packs).toHaveProperty('last_page');
    expect(typeof body.other).toBe('object');
    expect(Array.isArray(body.other)).toBe(false);
  });

  test('GET /banners devuelve una lista de productos', async ({ request }) => {
    const res = await request.get(apiUrl('/banners'));
    const body = await expectContract(res, '/banners', 'get', 200);

    expect(Array.isArray(body)).toBe(true);
    expect(body.length).toBeLessThanOrEqual(6);
  });

  test('GET /hot y /popular devuelven productos rankeados', async ({ request }) => {
    for (const path of ['/hot', '/popular']) {
      const res = await request.get(apiUrl(path));
      const body = await expectContract(res, path, 'get', 200);

      expect(Array.isArray(body)).toBe(true);
      expect(body.length).toBeLessThanOrEqual(3);
    }
  });

  test('GET /packs devuelve la página de packs', async ({ request }) => {
    const res = await request.get(apiUrl('/packs?page=1'));
    const body = await expectContract(res, '/packs', 'get', 200);

    expect(body.current_page).toBe(1);
    expect(Array.isArray(body.data)).toBe(true);
  });

  test('GET /tags devuelve un mapa de tags', async ({ request }) => {
    const res = await request.get(apiUrl('/tags'));
    const body = await expectContract(res, '/tags', 'get', 200);

    expect(typeof body).toBe('object');
    expect(Array.isArray(body)).toBe(false);
    for (const tag of Object.values(body)) {
      expect(typeof tag).toBe('string');
    }
  });
});

test.describe('Búsqueda', () => {
  test('GET /search devuelve productos y streams paginados', async ({ request }) => {
    const res = await request.get(apiUrl('/search?query=a&productos_page=1&streams_page=1'));
    const body = await expectContract(res, '/search', 'get', 200);

    expect(body.productos).toHaveProperty('data');
    expect(body.streams).toHaveProperty('data');
    expect(body.productos.current_page).toBe(1);
    expect(body.streams.current_page).toBe(1);
  });

  test('GET /search respeta per_page', async ({ request }) => {
    const res = await request.get(apiUrl('/search?query=a&per_page=1'));
    const body = await expectContract(res, '/search', 'get', 200);

    expect(Number(body.productos.per_page)).toBe(1);
    expect(Number(body.streams.per_page)).toBe(1);
  });

  test('GET /tag/search devuelve productos y streams paginados', async ({ request }) => {
    const res = await request.get(apiUrl('/tag/search?tag=onlyfans&productos_page=1&streams_page=1'));
    const body = await expectContract(res, '/tag/search', 'get', 200);

    expect(body.productos).toHaveProperty('data');
    expect(body.streams).toHaveProperty('data');
  });
});

test.describe('PPV y Model', () => {
  test('GET /ppv devuelve la página de streams', async ({ request }) => {
    const res = await request.get(apiUrl('/ppv?page=1'));
    const body = await expectContract(res, '/ppv', 'get', 200);

    expect(body.current_page).toBe(1);
    expect(Array.isArray(body.data)).toBe(true);
  });

  test('GET /ppv/{id} inexistente responde 404', async ({ request }) => {
    const res = await request.get(apiUrl('/ppv/999999999'));
    await expectContract(res, '/ppv/{id}', 'get', 404);
  });

  test('GET /model/{id} inexistente responde 404', async ({ request }) => {
    const res = await request.get(apiUrl('/model/999999999'));
    await expectContract(res, '/model/{id}', 'get', 404);
  });

  test('GET /model/redirect/id/{id} inexistente responde 404', async ({ request }) => {
    const res = await request.get(apiUrl('/model/redirect/id/999999999'));
    await expectContract(res, '/model/redirect/id/{id}', 'get', 404);
  });

  test('detalle de un pack existente cumple el contrato', async ({ request }) => {
    const packsRes = await request.get(apiUrl('/packs?page=1'));
    const packs = await packsRes.json();
    const first = packs?.data?.[0];

    test.skip(!first, 'No hay packs publicados en este entorno');

    const res = await request.get(apiUrl(`/model/${first.id}`));
    const body = await expectContract(res, '/model/{id}', 'get', 200);

    expect(body.id).toBe(first.id);
  });
});

test.describe('Publicidad', () => {
  test('GET /placements/{key} devuelve el slot con creatividades', async ({ request }) => {
    const res = await request.get(apiUrl('/placements/home_sidebar'));
    const body = await expectContract(res, '/placements/{key}', 'get', 200);

    expect(body.placement.key).toBe('home_sidebar');
    expect(Array.isArray(body.creatives)).toBe(true);
  });

  test('GET /placements/{key} inexistente responde 404', async ({ request }) => {
    const res = await request.get(apiUrl('/placements/no-existe'));
    const body = await expectContract(res, '/placements/{key}', 'get', 404);

    expect(body).toEqual({ error: 'placement_not_found' });
  });

  test('POST /ads/impression sin Origin responde 403', async ({ request }) => {
    const res = await request.post(apiUrl('/ads/impression'), {
      headers: { 'User-Agent': BROWSER_UA },
      data: { creative: 'contrato-inexistente', placement: 'home_sidebar' },
    });

    const body = await expectContract(res, '/ads/impression', 'post', 403);
    expect(body).toEqual({ error: 'forbidden' });
  });

  test('POST /ads/impression con payload inválido responde 422', async ({ request }) => {
    const res = await request.post(apiUrl('/ads/impression'), {
      headers: {
        Origin: API_ORIGIN,
        'User-Agent': BROWSER_UA,
      },
      data: { creative: 'contrato-inexistente' },
    });

    const body = await expectContract(res, '/ads/impression', 'post', 422);
    expect(body).toEqual({ error: 'invalid_payload' });
  });

  test('POST /ads/impression válido con creatividad inexistente responde 204', async ({ request }) => {
    const res = await request.post(apiUrl('/ads/impression'), {
      headers: {
        Origin: API_ORIGIN,
        'User-Agent': BROWSER_UA,
      },
      data: {
        creative: 'contrato-inexistente',
        placement: 'home_sidebar',
        uuid: 'contract-test-0001',
      },
    });

    await expectContract(res, '/ads/impression', 'post', 204);
  });
});

test.describe('Legacy', () => {
  test('GET /publicity/image/{key} inexistente responde 404', async ({ request }) => {
    const res = await request.get(apiUrl('/publicity/image/no-existe'));
    const body = await expectContract(res, '/publicity/image/{key}', 'get', 404);

    expect(body).toEqual({ error: 'Publicity not found' });
  });
});
