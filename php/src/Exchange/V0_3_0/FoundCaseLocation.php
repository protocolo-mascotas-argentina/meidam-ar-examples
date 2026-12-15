<?php

declare(strict_types=1);

namespace MeidamAr\Examples\Exchange\V0_3_0;

/**
 * Prepara la ubicación de un caso encontrado antes de mandarlo a otra plataforma con POST /cases (cases:write).
 *
 * Basado en la propuesta de MEIDAM-AR#4. Implementa:
 * - Intercambio 0.3.0, endpoints[6] (POST /cases): "location trae lat y lng, o state y city".
 *   Si no queda ninguna de las dos cosas, devuelve null: así no se puede enviar.
 * - Intercambio 0.3.0, obligations[3]: coordenadas redondeadas a tres decimales (con RoundCoordinates).
 * - MEIDAM-AR 0.3.0, $defs.location: las 24 provincias, los largos máximos y el formato del código postal.
 *
 * Este ejemplo no decide si el caso se comparte. Eso se resuelve antes: hace falta el
 * consentimiento de quien lo publicó (obligations[10]) y no se comparten casos cuyos
 * responsables se opusieron (obligations[4]).
 *
 * Decisiones de este ejemplo que el estándar no exige:
 * - Coordenadas: solo se usan si caen dentro del rectángulo que contiene a Argentina,
 *   Malvinas incluidas. Así se descartan errores comunes, como 0,0, los ejes invertidos
 *   o un punto de otro continente. El rectángulo también abarca partes de países
 *   vecinos, así que no prueba que el punto esté en Argentina ni en la provincia indicada.
 * - Código postal: un CPA completo (B1826ABC) se recorta a letra y cuatro dígitos (B1826),
 *   que es el formato del estándar y da menos detalle. Si la letra no corresponde a la
 *   provincia, el código se descarta: con datos que no coinciden, no se adivina cuál está bien.
 * - Calle: no se comparte nunca. Es texto libre, puede traer la altura, y el punto
 *   redondeado ya da la misma información.
 * - Textos más largos que lo que admite el esquema se descartan sin recortarlos:
 *   un nombre recortado puede ser el de otro lugar.
 */
final class FoundCaseLocation
{
    /**
     * Las provincias del esquema de MEIDAM-AR 0.3.0 y su letra ISO 3166-2:AR, que también es la primera del CPA.
     *
     * @var array<string, string>
     */
    public const PROVINCES = [
        'Ciudad Autónoma de Buenos Aires' => 'C',
        'Buenos Aires' => 'B',
        'Catamarca' => 'K',
        'Chaco' => 'H',
        'Chubut' => 'U',
        'Córdoba' => 'X',
        'Corrientes' => 'W',
        'Entre Ríos' => 'E',
        'Formosa' => 'P',
        'Jujuy' => 'Y',
        'La Pampa' => 'L',
        'La Rioja' => 'F',
        'Mendoza' => 'M',
        'Misiones' => 'N',
        'Neuquén' => 'Q',
        'Río Negro' => 'R',
        'Salta' => 'A',
        'San Juan' => 'J',
        'San Luis' => 'D',
        'Santa Cruz' => 'Z',
        'Santa Fe' => 'S',
        'Santiago del Estero' => 'G',
        'Tierra del Fuego' => 'V',
        'Tucumán' => 'T',
    ];

    /** Extremos de Argentina continental, Tierra del Fuego y Malvinas, con un margen de unos 10 km. */
    public const LAT_MIN = -55.15;

    public const LAT_MAX = -21.7;

    public const LNG_MIN = -73.65;

    public const LNG_MAX = -53.55;

    public const CITY_MAX = 50;

    public const ZONE_MAX = 80;

    /**
     * @param  array<string, mixed>  $location  La ubicación tal como la guarda la plataforma de origen.
     * @return array{country: 'AR', state: string, city?: string, zone?: string, postal_code?: string, lat?: float, lng?: float}|null
     */
    public static function prepare(array $location, LocationDetail $detail = LocationDetail::Point): ?array
    {
        $country = self::text($location['country'] ?? null);

        if ($country !== null && strtoupper($country) !== 'AR') {
            return null;
        }

        $state = self::text($location['state'] ?? null);

        if ($state === null || ! array_key_exists($state, self::PROVINCES)) {
            return null;
        }

        $shared = ['country' => 'AR', 'state' => $state];

        if (($city = self::text($location['city'] ?? null, self::CITY_MAX)) !== null) {
            $shared['city'] = $city;
        }

        if (($zone = self::text($location['zone'] ?? null, self::ZONE_MAX)) !== null) {
            $shared['zone'] = $zone;
        }

        if (($postalCode = self::postalCode($location['postal_code'] ?? null, $state)) !== null) {
            $shared['postal_code'] = $postalCode;
        }

        if ($detail === LocationDetail::Point && self::inArgentina($location['lat'] ?? null, $location['lng'] ?? null)) {
            $shared += RoundCoordinates::location(['lat' => $location['lat'], 'lng' => $location['lng']]);
        }

        return isset($shared['city']) || isset($shared['lat']) ? $shared : null;
    }

    public static function inArgentina(mixed $lat, mixed $lng): bool
    {
        return self::number($lat) && self::number($lng)
            && $lat >= self::LAT_MIN && $lat <= self::LAT_MAX
            && $lng >= self::LNG_MIN && $lng <= self::LNG_MAX;
    }

    public static function postalCode(mixed $value, string $state): ?string
    {
        $code = self::text($value);

        if ($code === null) {
            return null;
        }

        $code = strtoupper(str_replace(' ', '', $code));

        if (preg_match('/^\d{4}$/', $code) === 1) {
            return $code;
        }

        if (preg_match('/^([A-Z])(\d{4})(?:[A-Z]{3})?$/', $code, $parts) === 1 && $parts[1] === self::PROVINCES[$state]) {
            return $parts[1].$parts[2];
        }

        return null;
    }

    private static function text(mixed $value, ?int $max = null): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        if ($value === '' || ($max !== null && mb_strlen($value) > $max)) {
            return null;
        }

        return $value;
    }

    private static function number(mixed $value): bool
    {
        return (is_int($value) || is_float($value)) && is_finite($value);
    }
}
