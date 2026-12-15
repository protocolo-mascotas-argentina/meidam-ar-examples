<?php

declare(strict_types=1);

namespace MeidamAr\Examples\Exchange\V0_3_0;

/**
 * Qué tan precisa es la ubicación que se comparte.
 */
enum LocationDetail: string
{
    /** Provincia, ciudad, barrio y código postal. Sin coordenadas. */
    case Locality = 'locality';

    /** Lo mismo que Locality, más lat y lng redondeadas a tres decimales (unos 110 m). */
    case Point = 'point';
}
