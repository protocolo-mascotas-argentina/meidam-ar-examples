import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import { retryDelaySeconds } from '../../../src/exchange/0.3.0/retry-delay.mjs';
import { exchange } from '../../../src/spec.mjs';

const cases = JSON.parse(readFileSync(new URL('../../../../fixtures/retry-delay-0.3.0.json', import.meta.url)));

test('interpreta los segundos del 429 sin redondear ni programar el reintento', () => {
  assert.equal(exchange('0.3.0').errors.find(e => e.code === 'rate-limited').status, 429);
  for (const [header, expected] of cases) assert.equal(retryDelaySeconds(header), expected, JSON.stringify(header));
});
