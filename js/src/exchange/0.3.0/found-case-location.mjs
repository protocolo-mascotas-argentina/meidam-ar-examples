// Prepara la ubicación de un caso encontrado antes de mandarlo a otra plataforma con POST /cases (cases:write).
// Traducción de php/src/Exchange/V0_3_0/FoundCaseLocation.php, que explica cada decisión.
// Basado en la propuesta de MEIDAM-AR#4.
//
// Intercambio 0.3.0, endpoints[6] (POST /cases): "location trae lat y lng, o state y city".
// Intercambio 0.3.0, obligations[3]: coordenadas redondeadas a tres decimales.
// Este ejemplo no decide si el caso se comparte: antes hace falta el consentimiento de quien lo
// publicó (obligations[10]) y no se comparten casos cuyos responsables se opusieron (obligations[4]).
import { roundLocation } from './round-coordinates.mjs';

export const LocationDetail = Object.freeze({ Locality: 'locality', Point: 'point' });

// Las provincias del esquema de MEIDAM-AR 0.3.0 y su letra ISO 3166-2:AR, que también es la primera del CPA.
export const PROVINCES = Object.freeze({
  'Ciudad Autónoma de Buenos Aires': 'C',
  'Buenos Aires': 'B',
  Catamarca: 'K',
  Chaco: 'H',
  Chubut: 'U',
  Córdoba: 'X',
  Corrientes: 'W',
  'Entre Ríos': 'E',
  Formosa: 'P',
  Jujuy: 'Y',
  'La Pampa': 'L',
  'La Rioja': 'F',
  Mendoza: 'M',
  Misiones: 'N',
  Neuquén: 'Q',
  'Río Negro': 'R',
  Salta: 'A',
  'San Juan': 'J',
  'San Luis': 'D',
  'Santa Cruz': 'Z',
  'Santa Fe': 'S',
  'Santiago del Estero': 'G',
  'Tierra del Fuego': 'V',
  Tucumán: 'T',
});

// Extremos de Argentina continental, Tierra del Fuego y Malvinas, con un margen de unos 10 km.
// El rectángulo también abarca partes de países vecinos: descarta errores, no prueba que el punto esté en Argentina.
export const BOUNDS = Object.freeze({ latMin: -55.15, latMax: -21.7, lngMin: -73.65, lngMax: -53.55 });
export const CITY_MAX = 50;
export const ZONE_MAX = 80;

const hasOwn = (object, key) => Object.prototype.hasOwnProperty.call(object, key);
const isNumber = (value) => typeof value === 'number' && Number.isFinite(value);

// Cuenta caracteres Unicode, como maxLength en JSON Schema y mb_strlen en PHP.
function text(value, max = null) {
  if (typeof value !== 'string') {
    return null;
  }
  const trimmed = value.trim();
  if (trimmed === '' || (max !== null && Array.from(trimmed).length > max)) {
    return null;
  }
  return trimmed;
}

export function inArgentina(lat, lng) {
  return isNumber(lat) && isNumber(lng)
    && lat >= BOUNDS.latMin && lat <= BOUNDS.latMax
    && lng >= BOUNDS.lngMin && lng <= BOUNDS.lngMax;
}

export function postalCode(value, state) {
  const given = text(value);
  if (given === null) {
    return null;
  }
  const code = given.replaceAll(' ', '').toUpperCase();
  if (/^\d{4}$/.test(code)) {
    return code;
  }
  const parts = /^([A-Z])(\d{4})(?:[A-Z]{3})?$/.exec(code);
  return parts && parts[1] === PROVINCES[state] ? parts[1] + parts[2] : null;
}

export function prepareFoundCaseLocation(location, detail = LocationDetail.Point) {
  if (!location || typeof location !== 'object' || Array.isArray(location)) {
    return null;
  }

  const country = text(location.country);
  if (country !== null && country.toUpperCase() !== 'AR') {
    return null;
  }

  const state = text(location.state);
  if (state === null || !hasOwn(PROVINCES, state)) {
    return null;
  }

  const shared = { country: 'AR', state };

  const city = text(location.city, CITY_MAX);
  if (city !== null) {
    shared.city = city;
  }

  const zone = text(location.zone, ZONE_MAX);
  if (zone !== null) {
    shared.zone = zone;
  }

  const code = postalCode(location.postal_code, state);
  if (code !== null) {
    shared.postal_code = code;
  }

  if (detail === LocationDetail.Point && inArgentina(location.lat, location.lng)) {
    Object.assign(shared, roundLocation({ lat: location.lat, lng: location.lng }));
  }

  return hasOwn(shared, 'city') || hasOwn(shared, 'lat') ? shared : null;
}
