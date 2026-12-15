// Redondea lat y lng a tres decimales (unos 110 m) antes de compartir un caso.
// Traducción de php/src/Exchange/V0_3_0/RoundCoordinates.php.
//
// MEIDAM-AR Intercambio 0.3.0, obligations[3]:
//   "Redondear las coordenadas a tres decimales antes de compartirlas."
// Solo cambia lat y lng, y no modifica el objeto que recibe.

export const DECIMALS = 3;

const isNumber = (value) => typeof value === 'number' && Number.isFinite(value);

// Number.toFixed redondea el valor binario: -0.0005 queda en -0.001, igual que round() en PHP.
// El `+ 0` convierte -0 en 0.
const round = (value) => Number(value.toFixed(DECIMALS)) + 0;

export function roundLocation(location) {
  const shared = { ...location };
  for (const axis of ['lat', 'lng']) {
    if (isNumber(shared[axis])) {
      shared[axis] = round(shared[axis]);
    }
  }
  return shared;
}
