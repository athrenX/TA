import http from 'k6/http';
import { check, sleep } from 'k6';

// k6 options: gentle ramping load with basic SLO thresholds
export const options = {
  stages: [
    { duration: '10s', target: 10 },
    { duration: '30s', target: 10 },
    { duration: '10s', target: 30 },
    { duration: '30s', target: 30 },
    { duration: '10s', target: 0 },
  ],
  thresholds: {
    http_req_failed: ['rate<0.05'],        // < 5% requests failed
    http_req_duration: ['p(95)<1000'],     // 95% requests < 1s
  },
};

const BASE = __ENV.BASE_URL || 'http://127.0.0.1:9000';

export default function () {
  // Homepage
  const r1 = http.get(`${BASE}/`);
  check(r1, { 'GET / 200': (res) => res.status === 200 });

  // Product listing
  const r2 = http.get(`${BASE}/products.php`);
  check(r2, { 'GET /products.php 200': (res) => res.status === 200 });

  // Product detail with random id (some ids may 404 depending on data)
  const id = Math.floor(Math.random() * 20) + 1; // 1..20
  const r3 = http.get(`${BASE}/product_detail.php?id=${id}`);
  check(r3, {
    'GET /product_detail.php status okish': (res) => [200, 302, 404].includes(res.status),
  });

  // NOTE: Avoid state-changing endpoints (e.g., add_to_cart.php) in load tests
  // unless you target a dedicated test user and reset state between runs.

  sleep(1);
}
