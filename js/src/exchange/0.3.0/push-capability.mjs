// MEIDAM-AR Intercambio 0.3.0, discovery.fields (protocol_versions y
// capabilities), obligations[0] y endpoints[key=push]. Solo declaración
// local de un objeto JSON ya decodificado: no comprueba un dominio, servicio
// o clave, no valida el documento completo y nunca autoriza ni realiza un envío.
function isStringList(value) {
  if (!Array.isArray(value)) return false;
  for (const entry of value) {
    if (typeof entry !== 'string') return false;
  }
  return true;
}

export function isPushCapabilityAdvertised(discovery) {
  if (discovery === null || typeof discovery !== 'object' || Array.isArray(discovery)
      || !Object.hasOwn(discovery, 'protocol_versions')
      || !Object.hasOwn(discovery, 'capabilities')) {
    return false;
  }

  const { protocol_versions: versions, capabilities } = discovery;
  return isStringList(versions)
    && versions.includes('0.3.0')
    && isStringList(capabilities)
    && capabilities.includes('cases:write');
}
