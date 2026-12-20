<?php

declare(strict_types=1);

namespace MeidamAr\Examples\Exchange\V0_3_0;

/**
 * MEIDAM-AR Intercambio 0.3.0: discovery (/.well-known/meidam.json).
 * Comprueba una ficha ya obtenida de un origen conocido. No realiza solicitudes ni concede permisos.
 */
final class ReadDiscovery
{
    /** @param array<string, mixed> $discovery Ficha decodificada del host consultado. */
    public static function readDiscovery(string $host, array $discovery): string
    {
        if ($host === '' || ($discovery['publisher'] ?? null) !== $host) {
            return 'publisher_mismatch';
        }

        $protocol = $discovery['protocol_versions'] ?? null;
        $data = $discovery['meidam_versions'] ?? null;
        if (!is_array($protocol) || !array_is_list($protocol) || !in_array('0.3.0', $protocol, true)
            || !is_array($data) || !array_is_list($data) || !in_array('0.3.0', $data, true)) {
            return 'incompatible';
        }

        return 'compatible';
    }

}
