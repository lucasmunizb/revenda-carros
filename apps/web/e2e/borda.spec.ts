import { expect, test } from '@playwright/test';

// A borda de dev (Caddy → artisan serve / ng serve). As regras em si: `make test-caddy`.
const borda = process.env['BORDA_URL'] ?? 'http://localhost:8090';

for (const [host, path, status] of [
  ['painel.localhost', '/health', 200],
  ['painel.localhost', '/login', 200],
  ['loja.localhost', '/', 200],
  ['loja.localhost', '/api/v1/auth/login', 404],
] as const) {
  test(`borda: ${host}${path} responde ${status}`, async ({ request }) => {
    const res = await request.get(borda + path, { headers: { host } });
    expect(res.status()).toBe(status);
  });
}
