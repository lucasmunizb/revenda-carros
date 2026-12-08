// Smoke de carga (degrau 2). Thresholds conferidos em grafana.com/docs/k6/latest/using-k6/thresholds em 2026-12-08.
// Rodar: docker compose --profile tools run --rm k6   (BASE_URL padrão = api do compose)
import http from 'k6/http';
import { check, sleep } from 'k6';

const BASE_URL = __ENV.BASE_URL || 'http://api:8000';

export const options = {
  vus: 10,
  duration: '30s',
  thresholds: {
    http_req_failed: ['rate<0.01'],
    http_req_duration: ['p(95)<500'],
  },
};

export default function () {
  const res = http.get(`${BASE_URL}/health`);
  check(res, { 'health 200': (r) => r.status === 200 });
  sleep(1);
}
