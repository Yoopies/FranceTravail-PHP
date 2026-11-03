<?php

declare(strict_types=1);

namespace FranceTravail\Model\Smot\Enum;

/**
 * Anomaly type (TypeAnomalie).
 */
enum AnomalyType: string
{
    case ALC = 'ALC';
    case ALP = 'ALP';
    case INF = 'INF';
    case RJT = 'RJT';
}
