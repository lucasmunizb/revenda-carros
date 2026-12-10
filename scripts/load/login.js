// Carga do login da equipe. Rodar: make teste && make carga-login
// 15 logins = 3 contas da demo × 5: o máximo dentro do rate limit (5/min por e-mail, 20/min por IP).
// Meta de p95 em docs/SCALE.md. Amostra pequena contra o servidor de dev: não é número de escala.
import http from 'k6/http';
import { check, fail } from 'k6';

const BASE_URL = __ENV.BASE_URL || 'http://api:8000';
const CONTAS = ['dono', 'manager', 'seller'];

export const options = {
  vus: 1,
  iterations: 15,
  thresholds: {
    checks: ['rate==1'],
    'http_req_duration{name:login}': ['p(95)<800'],
  },
};

export default function () {
  const csrf = http.get(`${BASE_URL}/sanctum/csrf-cookie`);
  if (csrf.status !== 204) fail(`csrf-cookie ${csrf.status}`);
  // Cookies à mão: são `Secure` e o jar do k6 não os devolve em http.
  const cookie = Object.values(csrf.cookies).map(([c]) => `${c.name}=${c.value}`).join('; ');

  const res = http.post(
    `${BASE_URL}/api/v1/auth/login`,
    JSON.stringify({ email: `${CONTAS[__ITER % CONTAS.length]}@demo.local`, password: 'password-demo' }),
    {
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        Cookie: cookie,
        'X-XSRF-TOKEN': decodeURIComponent(csrf.cookies['XSRF-TOKEN'][0].value),
      },
      tags: { name: 'login' },
    },
  );
  check(res, { 'login 204': (r) => r.status === 204 });
}
