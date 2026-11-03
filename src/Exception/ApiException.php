<?php

declare(strict_types=1);

namespace FranceTravail\Exception;

/**
 * Raised when the France Travail API answers with an HTTP error status (>= 400)
 * or with a body that cannot be decoded.
 */
class ApiException extends FranceTravailException
{
    public function __construct(
        string $message,
        private readonly int $statusCode,
        private readonly string $responseBody = '',
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $statusCode, $previous);
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function getResponseBody(): string
    {
        return $this->responseBody;
    }

    /**
     * Decoded JSON error body, or null when the body is empty or not JSON.
     *
     * @return array<string, mixed>|null
     */
    public function getDecodedResponseBody(): ?array
    {
        if ('' === $this->responseBody) {
            return null;
        }

        $decoded = json_decode($this->responseBody, true);

        return \is_array($decoded) ? $decoded : null;
    }
}
