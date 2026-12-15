import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import {
  LocationDetail, PROVINCES, inArgentina, postalCode, prepareFoundCaseLocation as prepare,
} from '../../../src/exchange/0.3.0/found-case-location.mjs';
import { errors, exchange, specPath } from '../../../src/spec.mjs';

const SAMPLE = Object.freeze({
  country: 'AR',
  state: 'Jujuy',
  city: ' Perico ',
  zone: 'Barrio inventado',
  postal_code: 'Y4608ABC',
  street: 'Calle inventada 123',
  lat: -24.381234,
  lng: -65.111739,
});

const LOCALITY = Object.freeze({
  country: 'AR', state: 'Jujuy', city: 'Perico', zone: 'Barrio inventado', postal_code: 'Y4608',
});

test('las cláusulas citadas están en la especificación', () => {
  const spec = exchange('0.3.0');
  assert.equal(spec.endpoints[6].method, 'POST');
  assert.equal(spec.endpoints[6].path, '/cases');
  assert.match(spec.endpoints[6].description, /location trae lat y lng, o state y city/);
  assert.match(spec.obligations[10], /^Publicar casos en otra plataforma \(cases:write\) solo con el consentimiento/);
  assert.match(spec.obligations[4], /^No compartir casos cuyos responsables se opusieron/);
});

test('las provincias son las del esquema', () => {
  const schema = JSON.parse(readFileSync(specPath('dist/standard/0.3.0/pet.schema.json'), 'utf8'));
  const states = schema.$defs.location.properties.state.oneOf.map((option) => option.const);
  assert.deepEqual(Object.keys(PROVINCES), states);
  assert.equal(new Set(Object.values(PROVINCES)).size, 24);
});

test('por defecto comparte la localidad y el punto redondeado', () => {
  assert.deepEqual(prepare(SAMPLE), { ...LOCALITY, lat: -24.381, lng: -65.112 });
});

test('puede compartir solo la localidad', () => {
  assert.deepEqual(prepare(SAMPLE, LocationDetail.Locality), LOCALITY);
});

test('nunca comparte la calle', () => {
  for (const detail of Object.values(LocationDetail)) {
    assert.equal(Object.hasOwn(prepare(SAMPLE, detail), 'street'), false);
  }
});

for (const [name, lat, lng] of [
  ['isla Null (0,0)', 0, 0],
  ['ejes invertidos', -65.111739, -24.381234],
  ['Londres', 51.5, -0.12],
  ['Antártida', -64.2, -56.6],
  ['mitad del par', -24.381234, null],
  ['texto', '-24.38', '-65.11'],
  ['no es un número', NaN, -65.111739],
  ['infinito', -24.381234, -Infinity],
]) {
  test(`un punto fuera de Argentina o incompleto nunca se comparte: ${name}`, () => {
    assert.deepEqual(prepare({ ...SAMPLE, lat, lng }), LOCALITY);
  });
}

for (const [name, lat, lng] of [
  ['La Quiaca, extremo norte', -22.105, -65.597],
  ['Ushuaia', -54.801, -68.303],
  ['Bernardo de Irigoyen, extremo este', -26.255, -53.646],
  ['Malvinas', -51.692, -57.858],
  ['Hielos continentales, extremo oeste', -49.3, -73.5],
]) {
  test(`un punto en Argentina se comparte: ${name}`, () => {
    assert.equal(inArgentina(lat, lng), true);
  });
}

test('sin ciudad igual comparte el punto', () => {
  assert.deepEqual(
    prepare({ state: 'Jujuy', lat: -24.381234, lng: -65.111739 }),
    { country: 'AR', state: 'Jujuy', lat: -24.381, lng: -65.112 },
  );
});

for (const [name, location, detail] of [
  ['ni ciudad ni punto', { state: 'Jujuy' }, LocationDetail.Point],
  ['punto pero sin permiso para mandarlo', { state: 'Jujuy', lat: -24.381, lng: -65.112 }, LocationDetail.Locality],
  ['ciudad en blanco', { state: 'Jujuy', city: '   ' }, LocationDetail.Point],
  ['ciudad más larga que el esquema', { state: 'Jujuy', city: 'x'.repeat(51) }, LocationDetail.Locality],
  ['provincia desconocida', { state: 'Narnia', city: 'Perico' }, LocationDetail.Point],
  ['sin provincia', { city: 'Perico' }, LocationDetail.Point],
  ['otro país', { country: 'CL', state: 'Jujuy', city: 'Perico' }, LocationDetail.Point],
  ['no es un objeto', null, LocationDetail.Point],
]) {
  test(`devuelve null cuando POST /cases no lo aceptaría: ${name}`, () => {
    assert.equal(prepare(location, detail), null);
  });
}

test('el país siempre es AR y se lee sin importar mayúsculas', () => {
  assert.equal(prepare({ ...SAMPLE, country: 'ar' }).country, 'AR');
  assert.equal(prepare({ ...SAMPLE, country: null }).country, 'AR');
});

for (const [name, given, state, expected] of [
  ['cuatro dígitos', '4608', 'Jujuy', '4608'],
  ['letra y cuatro dígitos', 'Y4608', 'Jujuy', 'Y4608'],
  ['CPA completo se recorta', 'Y4608ABC', 'Jujuy', 'Y4608'],
  ['minúsculas y espacios', ' b 1826 ', 'Buenos Aires', 'B1826'],
  ['letra de otra provincia', 'B1826', 'Jujuy', null],
  ['formato desconocido', '46080', 'Jujuy', null],
  ['no es texto', 4608, 'Jujuy', null],
]) {
  test(`el código postal sigue el estándar y la provincia: ${name}`, () => {
    assert.equal(postalCode(given, state), expected);
  });
}

test('cada resultado es una ubicación válida', () => {
  for (const detail of Object.values(LocationDetail)) {
    assert.deepEqual(errors(prepare(SAMPLE, detail), '0.3.0', '#/$defs/location'), []);
  }
});
