<?php

declare(strict_types=1);

namespace FranceTravail\Model;

final class OAuthRequestParameters
{
    public const GRANT_TYPE = 'client_credentials';

    /**
     * @param list<string> $scopes
     */
    public function __construct(
        private readonly string $clientId,
        private readonly string $clientSecret,
        private readonly array $scopes,
    ) {
        if ('' === $clientId || '' === $clientSecret) {
            throw new \InvalidArgumentException('Client id and client secret must not be empty.');
        }
    }

    /**
     * Form parameters sent to the token endpoint.
     *
     * @return array<string, string>
     */
    public function getParameters(): array
    {
        return [
            'grant_type' => self::GRANT_TYPE,
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
            'scope' => implode(' ', $this->scopes),
        ];
    }
}
