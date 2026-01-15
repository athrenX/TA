import http from 'k6/http';
import { sleep } from 'k6';

export const options = {
  stages: [
    { duration: '5s', target: 0 },
    { duration: '5s', target: 200 }, // spike up fast
    { duration: '10s', target: 200 },
    { duration: '5s', target: 0 },   // drop fast
  ],
  thresholds: {
    http_req_failed: ['rate<0.1'],   // allow some errors during spikes
    http_req_duration: ['p(95)<3000'],
  },
};

const BASE = __ENV.BASE_URL || 'http://127.0.0.1:9000';

export default function () {
  http.get(`${BASE}/`);
  sleep(0.1);
}
