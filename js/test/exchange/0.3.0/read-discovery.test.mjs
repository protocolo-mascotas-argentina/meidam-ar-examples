import assert from 'node:assert/strict';
import test from 'node:test';
import { readDiscovery } from '../../../src/exchange/0.3.0/read-discovery.mjs';

const discovery = {
  publisher: 'origen.example',
  protocol_versions: ['0.2.0', '0.3.0'],
  meidam_versions: ['0.3.0'],
};

const discoveryCases = [
  ["ficha compatible",{},"compatible"],
  ["capacidad anunciada no cambia la decisión",{"capabilities":["cases:write"]},"compatible"],
  ["otro editor",{"publisher":"otra.example"},"publisher_mismatch"],
  ["falta editor",{"publisher":null},"publisher_mismatch"],
  ["solo versión de intercambio coincide",{"meidam_versions":["0.2.0"]},"incompatible"],
  ["solo versión de datos coincide",{"protocol_versions":["0.4.0"]},"incompatible"],
  ["versión no es una lista",{"protocol_versions":"0.3.0"},"incompatible"],
  ["falta versión de datos",{"meidam_versions":null},"incompatible"],
];
for (const [name, changes, expected] of discoveryCases) {
  test(name, () => assert.equal(readDiscovery('origen.example', { ...discovery, ...changes }), expected));
}
