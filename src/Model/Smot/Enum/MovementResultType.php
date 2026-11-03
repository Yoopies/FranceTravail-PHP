<?php

declare(strict_types=1);

namespace FranceTravail\Model\Smot\Enum;

/**
 * Movement result type (TypeMouvementResultat). May be null in the API, usually when an error occurred.
 */
enum MovementResultType: string
{
    case ANNULATION = 'ANNULATION';
    case BAC_A_SABLE = 'BAC_A_SABLE';
    case CREATION = 'CREATION';
    case DEMANDE_ANNULATION = 'DEMANDE_ANNULATION';
    case MODIFICATION = 'MODIFICATION';
    case SUPPRESSION = 'SUPPRESSION';
}
