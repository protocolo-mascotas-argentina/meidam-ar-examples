// MEIDAM-AR Intercambio 0.3.0: discovery (/.well-known/meidam.json).
// Comprueba una ficha ya obtenida de un origen conocido. No realiza solicitudes ni concede permisos.
export function readDiscovery(host, discovery) {
  if (typeof host !== 'string' || host === '' || discovery?.publisher !== host) {
    return 'publisher_mismatch';
  }
  const { protocol_versions: protocol, meidam_versions: data } = discovery;
  if (!Array.isArray(protocol) || !protocol.includes('0.3.0') ||
      !Array.isArray(data) || !data.includes('0.3.0')) {
    return 'incompatible';
  }
  return 'compatible';
}
