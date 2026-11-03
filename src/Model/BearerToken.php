<?php

declare(strict_types=1);

namespace FranceTravail\Model;

final class BearerToken
{
    /**
     * Seconds subtracted from the token lifetime so it is renewed before France Travail rejects it.
     */
    public const EXPIRATION_MARGIN = 30;

    private readonly \DateTimeImmutable $expiresAt;

    public function __construct(
        private readonly string $accessToken,
        int $expiresIn,
    ) {
        $this->expiresAt = (new \DateTimeImmutable())->modify(sprintf('+%d seconds', $expiresIn - self::EXPIRATION_MARGIN));
    }

    public function isExpired(): bool
    {
        return new \DateTimeImmutable() >= $this->expiresAt;
    }

    public function getAccessToken(): string
    {
        return $this->accessToken;
    }

    public function getExpiresAt(): \DateTimeImmutable
    {
        return $this->expiresAt;
    }
}
