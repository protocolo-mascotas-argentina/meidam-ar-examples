import assert from 'node:assert/strict';
import test from 'node:test';
import { roundLocation } from '../../../src/exchange/0.3.0/round-coordinates.mjs';
import { errors, exchange } from '../../../src/spec.mjs';

test('la cláusula citada está en la especificación', () => {
  assert.equal(exchange('0.3.0').obligations[3], 'Redondear las coordenadas a tres decimales antes de compartirlas.');
});

for (const [name, given, expected] of [
  ['redondea hacia abajo', -24.381234, -24.381],
  ['redondea hacia arriba', -65.111739, -65.112],
  ['deja como está lo que ya tiene menos decimales', -34.7, -34.7],
  ['acepta enteros', -34, -34],
  ['no deja un cero negativo', -0.0001, 0],
]) {
  test(`redondea ambos ejes a tres decimales: ${name}`, () => {
    const shared = roundLocation({ state: 'Jujuy', lat: given, lng: given });
    assert.ok(Object.is(shared.lat, expected));
    assert.ok(Object.is(shared.lng, expected));
  });
}

test('no toca los demás campos ni el objeto que recibe', () => {
  const location = Object.freeze({ country: 'AR', state: 'Jujuy', city: 'Perico', zone: null, lat: null, lng: null });
  assert.deepEqual(roundLocation(location), location);
});

test('la ubicación redondeada es válida y nunca tiene más de tres decimales', () => {
  const shared = roundLocation({ country: 'AR', state: 'Jujuy', city: 'Perico', lat: -24.381234, lng: -65.111739 });
  assert.deepEqual(errors(shared, '0.3.0', '#/$defs/location'), []);
  assert.doesNotMatch(JSON.stringify(shared), /\d\.\d{4,}/);
});
