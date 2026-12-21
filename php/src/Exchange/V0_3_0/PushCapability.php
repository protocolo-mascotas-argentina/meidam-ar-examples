<?php

declare(strict_types=1);

namespace MeidamAr\Examples\Exchange\V0_3_0;

/**
 * Lee una declaración local de descubrimiento de Intercambio 0.3.0.
 *
 * MEIDAM-AR Intercambio 0.3.0, discovery.fields (protocol_versions y
 * capabilities), obligations[0] y endpoints[key=push]: los opcionales
 * que atiende una plataforma se anuncian en capabilities.
 *
 * Recibe un objeto JSON ya decodificado (json_decode sin associative).
 * false también representa entradas ausentes o malformadas para esta
 * comprobación. No valida el resto del descubrimiento, una clave, el
 * dominio de origen, la disponibilidad del servicio ni autoriza un envío.
 */
final class PushCapability
{
    public static function isAdvertised(mixed $discovery): bool
    {
        if (!$discovery instanceof \stdClass) {
            return false;
        }

        $versions = $discovery->protocol_versions ?? null;
        $capabilities = $discovery->capabilities ?? null;

        return self::isStringList($versions)
            && in_array('0.3.0', $versions, true)
            && self::isStringList($capabilities)
            && in_array('cases:write', $capabilities, true);
    }

    private static function isStringList(mixed $list): bool
    {
        if (!is_array($list) || !array_is_list($list)) {
            return false;
        }

        foreach ($list as $entry) {
            if (!is_string($entry)) {
                return false;
            }
        }

        return true;
    }
}
