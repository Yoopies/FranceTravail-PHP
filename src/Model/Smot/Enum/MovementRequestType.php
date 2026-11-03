<?php

declare(strict_types=1);

namespace FranceTravail\Model\Smot\Enum;

/**
 * Movement request type (TypeMouvementDemande).
 */
enum MovementRequestType: string
{
    case ANNULATION = 'ANNULATION';
    case CREATION = 'CREATION';
    case DEMANDE_ANNULATION = 'DEMANDE_ANNULATION';
    case DEPOT = 'DEPOT';
    case MODIFICATION = 'MODIFICATION';
    case SUPPRESSION = 'SUPPRESSION';
}
