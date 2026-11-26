import http from 'k6/http';
import { check } from 'k6';
import { Counter } from 'k6/metrics';

const router = __ENV.ROUTER || 'fast-route';
const baseUrl = __ENV.BASE_URL || 'http://127.0.0.1:8080';
const virtualUsers = Number.parseInt(__ENV.VUS || '10', 10);
const duration = __ENV.DURATION || '10s';

export const routedOperations = new Counter('routed_operations');

export const options = {
  discardResponseBodies: true,
  scenarios: {
    router_load: {
      executor: 'constant-vus',
      vus: virtualUsers,
      duration,
      gracefulStop: '2s',
      tags: { router },
    },
  },
  thresholds: {
    checks: ['rate>0.99'],
    http_req_failed: ['rate<0.01'],
  },
  summaryTrendStats: ['avg', 'med', 'p(90)', 'p(95)', 'p(99)', 'max'],
};

export default function () {
  const response = http.get(`${baseUrl}/benchmark/${router}`, {
    tags: { name: `benchmark-${router}`, router },
  });
  const operations = Number.parseInt(response.headers['X-Routed-Operations'] || '0', 10);

  routedOperations.add(operations, { router });
  check(response, {
    'status is 200': (result) => result.status === 200,
    'routing operations were reported': () => operations > 0,
  });
}
