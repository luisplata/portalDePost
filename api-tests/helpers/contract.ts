import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';
import OpenAPIResponseValidator from 'openapi-response-validator';
import { parse } from 'yaml';
import { expect, type APIResponse } from '@playwright/test';

const SPEC_PATH = resolve(__dirname, '../../docs/openapi.yaml');
const spec = parse(readFileSync(SPEC_PATH, 'utf8'));

type Method = 'get' | 'post';

const validators = new Map<string, OpenAPIResponseValidator>();

export const API_BASE_URL = (
  process.env.API_BASE_URL ?? 'http://localhost/api'
).replace(/\/+$/, '');

export const API_ORIGIN = new URL(API_BASE_URL).origin;

/** Arma la URL completa contra la API bajo prueba (ej: /home -> http://localhost/api/home). */
export function apiUrl(path: string): string {
  return `${API_BASE_URL}${path}`;
}

function getValidator(path: string, method: Method): OpenAPIResponseValidator {
  const key = `${method} ${path}`;
  const cached = validators.get(key);
  if (cached) return cached;

  const operation = spec?.paths?.[path]?.[method];
  if (!operation) {
    throw new Error(`Operación no definida en docs/openapi.yaml: ${key}`);
  }

  const validator = new OpenAPIResponseValidator({
    responses: operation.responses,
    components: spec.components,
  });
  validators.set(key, validator);
  return validator;
}

/**
 * Verifica que el status y el cuerpo de la respuesta cumplan el contrato
 * definido en docs/openapi.yaml. Devuelve el JSON parseado.
 */
export async function expectContract(
  response: APIResponse,
  specPath: string,
  method: Method,
  expectedStatus: number,
): Promise<any> {
  expect(
    response.status(),
    `${method.toUpperCase()} ${specPath} -> status`,
  ).toBe(expectedStatus);

  if (expectedStatus === 204 || expectedStatus === 302) {
    return undefined;
  }

  const body = await response.json();
  const errors = getValidator(specPath, method).validateResponse(
    String(expectedStatus),
    body,
  );

  expect(errors, JSON.stringify(errors, null, 2)).toBeUndefined();
  return body;
}
