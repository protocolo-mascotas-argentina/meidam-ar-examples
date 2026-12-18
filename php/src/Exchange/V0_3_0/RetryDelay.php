<?php

declare(strict_types=1);

namespace MeidamAr\Examples\Exchange\V0_3_0;

/** MEIDAM-AR Intercambio 0.3.0, convención Límites y error rate-limited (429). */
final class RetryDelay
{
    /** Segundos exactos como texto; null no autoriza a reintentar de inmediato. No programa nada. */
    public static function seconds(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $value = trim($value, " \t");
        if (preg_match('/\A[0-9]+\z/', $value) !== 1) {
            return null;
        }

        return ltrim($value, '0') ?: '0';
    }
}
