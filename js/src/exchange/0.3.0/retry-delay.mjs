/** MEIDAM-AR Intercambio 0.3.0, convención Límites y rate-limited (429). */
export function retryDelaySeconds(value) {
  if (value == null) return null;
  const trimmed = value.replace(/^[ \t]+|[ \t]+(?![\s\S])/g, '');
  // The end assertion must not match before a final line break.
  if (!/^[0-9]+(?![\s\S])/.test(trimmed)) return null;
  return trimmed.replace(/^0+/, '') || '0';
}
