<?php

declare(strict_types=1);

namespace FranceTravail;

use FranceTravail\Exception\ApiException;
use FranceTravail\Exception\AuthenticationException;
use FranceTravail\Exception\FranceTravailException;
use FranceTravail\Model\BearerToken;
use FranceTravail\Model\OAuthRequestParameters;
use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\RequestOptions;
use Psr\Http\Message\ResponseInterface;

/**
 * Shared OAuth2 (client credentials) authentication and HTTP plumbing for every francetravail.io API.
 */
abstract class AbstractFranceTravailClient
{
    public const DEFAULT_TOKEN_URL = 'https://entreprise.francetravail.fr/connexion/oauth2/access_token';
    public const PARTNER_REALM = '/partenaire';

    private ClientInterface $httpClient;

    private ?BearerToken $bearerToken = null;

    private readonly string $apiUrl;

    private readonly string $tokenUrl;

    /**
     * @param string               $apiUrl     Base URL of the API, without trailing slash (e.g. https://api.francetravail.io/partenaire/xxx/v1)
     * @param ClientInterface|null $httpClient Guzzle client used for both token and API calls
     * @param string|null          $tokenUrl   OAuth2 token URL, defaults to the France Travail partner token URL
     */
    protected function __construct(
        private readonly OAuthRequestParameters $oAuthParameters,
        string $apiUrl,
        ?ClientInterface $httpClient = null,
        ?string $tokenUrl = null,
        private readonly string $realm = self::PARTNER_REALM,
    ) {
        $this->apiUrl = rtrim($apiUrl, '/');
        $this->tokenUrl = $tokenUrl ?? self::DEFAULT_TOKEN_URL;
        $this->httpClient = $httpClient ?? new Client([
            RequestOptions::TIMEOUT => 60,
            RequestOptions::CONNECT_TIMEOUT => 10,
        ]);
    }

    /**
     * Replaces the Guzzle client (e.g. to add middlewares or for testing).
     */
    public function setHttpClient(ClientInterface $httpClient): void
    {
        $this->httpClient = $httpClient;
    }

    /**
     * Sends an authenticated request to the API.
     *
     * Returns the decoded JSON body, or null when the API answers without content (e.g. 204).
     * When the API rejects the access token (401), a new token is requested and the call is retried once.
     *
     * @param array<string, scalar>     $query
     * @param array<string, mixed>|null $json
     *
     * @throws ApiException
     * @throws AuthenticationException
     * @throws FranceTravailException
     *
     * @return array<string, mixed>|null
     */
    public function request(string $method, string $path, array $query = [], ?array $json = null): ?array
    {
        $response = $this->sendApiRequest($method, $path, $query, $json);

        if (401 === $response->getStatusCode()) {
            $this->bearerToken = null;
            $response = $this->sendApiRequest($method, $path, $query, $json);
        }

        return $this->handleResponse($response);
    }

    /**
     * @param array<string, scalar>     $query
     * @param array<string, mixed>|null $json
     */
    private function sendApiRequest(string $method, string $path, array $query, ?array $json): ResponseInterface
    {
        $options = [
            RequestOptions::HTTP_ERRORS => false,
            RequestOptions::HEADERS => [
                'Accept' => 'application/json',
                'Authorization' => 'Bearer '.$this->getAccessToken(),
            ],
        ];

        if ([] !== $query) {
            $options[RequestOptions::QUERY] = $query;
        }

        if (null !== $json) {
            $options[RequestOptions::JSON] = $json;
        }

        return $this->send($method, $this->apiUrl.'/'.ltrim($path, '/'), $options);
    }

    private function getAccessToken(): string
    {
        if (null === $this->bearerToken || $this->bearerToken->isExpired()) {
            $this->bearerToken = $this->authenticate();
        }

        return $this->bearerToken->getAccessToken();
    }

    private function authenticate(): BearerToken
    {
        $response = $this->send('POST', $this->tokenUrl, [
            RequestOptions::HTTP_ERRORS => false,
            RequestOptions::QUERY => ['realm' => $this->realm],
            RequestOptions::HEADERS => ['Accept' => 'application/json'],
            RequestOptions::FORM_PARAMS => $this->oAuthParameters->getParameters(),
        ]);

        $statusCode = $response->getStatusCode();
        $body = (string) $response->getBody();

        if ($statusCode >= 400) {
            throw new AuthenticationException(sprintf('France Travail authentication failed with HTTP %d.', $statusCode), $statusCode, $body);
        }

        $data = json_decode($body, true);

        if (!\is_array($data) || !isset($data['access_token']) || !\is_string($data['access_token'])) {
            throw new AuthenticationException('France Travail token response does not contain an access_token.', $statusCode, $body);
        }

        return new BearerToken($data['access_token'], (int) ($data['expires_in'] ?? 0));
    }

    /**
     * @param array<string, mixed> $options
     */
    private function send(string $method, string $uri, array $options): ResponseInterface
    {
        try {
            return $this->httpClient->request($method, $uri, $options);
        } catch (GuzzleException $e) {
            throw new FranceTravailException(sprintf('HTTP request to France Travail failed: %s', $e->getMessage()), 0, $e);
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    private function handleResponse(ResponseInterface $response): ?array
    {
        $statusCode = $response->getStatusCode();
        $body = (string) $response->getBody();

        if ($statusCode >= 400) {
            throw new ApiException(sprintf('France Travail API error: HTTP %d %s.', $statusCode, $response->getReasonPhrase()), $statusCode, $body);
        }

        if (204 === $statusCode || '' === trim($body)) {
            return null;
        }

        try {
            $data = json_decode($body, true, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new ApiException('France Travail API returned an invalid JSON body.', $statusCode, $body, $e);
        }

        if (!\is_array($data)) {
            throw new ApiException('France Travail API returned an unexpected JSON body.', $statusCode, $body);
        }

        return $data;
    }
}
