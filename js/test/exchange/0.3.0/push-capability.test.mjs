import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import { isPushCapabilityAdvertised } from '../../../src/exchange/0.3.0/push-capability.mjs';

const fixtures = JSON.parse(readFileSync(new URL(
  '../../../../fixtures/push-capability-0.3.0.json', import.meta.url,
), 'utf8'));

for (const { name, discovery, expected } of fixtures) {
  test(name, () => assert.equal(isPushCapabilityAdvertised(discovery), expected));
}
