<?php

declare(strict_types=1);

namespace FranceTravail;

use FranceTravail\Endpoint\Smot\Report;
use FranceTravail\Model\OAuthRequestParameters;
use GuzzleHttp\ClientInterface;

/**
 * Client for the "Suivre mes offres transférées" (SMOT) API.
 *
 * @see https://francetravail.io/produits-partages/catalogue/suivre-offres-transferee
 */
class SmotClient extends AbstractFranceTravailClient
{
    public const API_URL = 'https://api.francetravail.io/partenaire/suivre-mes-offres-transferees/v1';

    public const OAUTH_SCOPES = [
        'suivre-mes-offres-transferees',
        'api_suivre-mes-offres-transfereesv1',
    ];

    public readonly Report $report;

    /**
     * @param string               $clientId     Client id of the francetravail.io application
     * @param string               $clientSecret Client secret of the francetravail.io application
     * @param ClientInterface|null $httpClient   Custom Guzzle client (middlewares, proxy, tests...)
     * @param string|null          $apiUrl       Overrides the API base URL
     * @param string|null          $tokenUrl     Overrides the OAuth2 token URL
     * @param list<string>|null    $scopes       Overrides the OAuth2 scopes
     */
    public function __construct(
        string $clientId,
        string $clientSecret,
        ?ClientInterface $httpClient = null,
        ?string $apiUrl = null,
        ?string $tokenUrl = null,
        ?array $scopes = null,
    ) {
        parent::__construct(
            new OAuthRequestParameters($clientId, $clientSecret, $scopes ?? self::OAUTH_SCOPES),
            $apiUrl ?? self::API_URL,
            $httpClient,
            $tokenUrl,
        );

        $this->report = new Report($this);
    }
}
