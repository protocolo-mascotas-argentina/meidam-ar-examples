# MEIDAM-AR · Ejemplos

Ejemplos de código para implementar [MEIDAM-AR](https://github.com/protocolo-mascotas-argentina/MEIDAM-AR), el modelo de datos de mascotas, y **MEIDAM-AR Intercambio**, el protocolo para que dos plataformas compartan casos.

> **No normativo.** Lo que manda es la especificación. Si un ejemplo y la especificación no coinciden, se corrige el ejemplo.

## Lenguajes

| Lenguaje | Carpeta | Estado |
|---|---|---|
| PHP 8.2+ | [`php/`](php/) | primero: cada ejemplo nace acá |
| JavaScript (Node 22+) | [`js/`](js/) | traducciones de los ejemplos PHP |

## Ejemplos

| Ejemplo | Versión | Cláusula | PHP | JS |
|---|---|---|---|---|
| Redondear coordenadas antes de compartir | Intercambio 0.3.0 | `obligations[3]` | [RoundCoordinates](php/src/Exchange/V0_3_0/RoundCoordinates.php) | — |
| Leer la ficha de descubrimiento de un origen conocido | Intercambio 0.3.0 | [`discovery`](https://github.com/protocolo-mascotas-argentina/MEIDAM-AR/blob/v0.3.0/exchange/0.3.0.json) | [ReadDiscovery](php/src/Exchange/V0_3_0/ReadDiscovery.php) | [read-discovery](js/src/exchange/0.3.0/read-discovery.mjs) |

### Descubrimiento de un origen conocido

El ejemplo recibe una ficha ya decodificada de `/.well-known/meidam.json` y el dominio del que se obtuvo. Comprueba que el dominio coincide con `publisher` y que tanto `protocol_versions` como `meidam_versions` incluyen `0.3.0`. Solo comprueba identidad declarada y compatibilidad de versiones: no busca plataformas, no hace solicitudes, no valida el documento completo ni concede permisos.

## Cómo se usa la especificación

Las pruebas validan lo que produce cada ejemplo contra el JSON Schema y el OpenAPI publicados, en la versión que indica el ejemplo:

- **PHP**: el paquete Composer `protocolo-mascotas-argentina/meidam-ar`, que se instala desde el repositorio en GitHub;
- **JS**: `npm run spec` clona el tag de MEIDAM-AR indicado en `js/package.json` (`meidam.tag`) en `js/.meidam-ar/`.

```bash
cd php && composer install && composer test
cd js && npm install && npm run spec && npm test
```

Para sumar un ejemplo, mirá [CONTRIBUTING.md](CONTRIBUTING.md).

## Licencia

El código está bajo [MIT](LICENSE). La especificación MEIDAM-AR tiene su propia licencia (CC-BY-4.0).
