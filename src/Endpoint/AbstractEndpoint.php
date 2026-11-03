<?php

declare(strict_types=1);

namespace FranceTravail\Endpoint;

use FranceTravail\AbstractFranceTravailClient;

abstract class AbstractEndpoint
{
    public function __construct(
        protected readonly AbstractFranceTravailClient $client,
    ) {
    }
}
