<?php

declare(strict_types=1);

namespace FranceTravail\Tests;

use FranceTravail\SmotClient;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

abstract class ClientTestCase extends TestCase
{
    /** @var list<array{request: RequestInterface}> */
    protected array $history = [];

    protected MockHandler $mock;

    protected Client $httpClient;

    protected function createClient(Response ...$responses): SmotClient
    {
        $this->history = [];
        $this->mock = new MockHandler($responses);
        $stack = HandlerStack::create($this->mock);
        $stack->push(Middleware::history($this->history));

        $this->httpClient = new Client(['handler' => $stack]);

        return new SmotClient('my-client-id', 'my-client-secret', $this->httpClient);
    }

    protected static function tokenResponse(string $token = 'token-1', int $expiresIn = 1499): Response
    {
        return new Response(200, ['Content-Type' => 'application/json'], json_encode([
            'scope' => 'suivre-mes-offres-transferees api_suivre-mes-offres-transfereesv1',
            'expires_in' => $expiresIn,
            'token_type' => 'Bearer',
            'access_token' => $token,
        ], \JSON_THROW_ON_ERROR));
    }

    protected static function jsonResponse(string|array $body, int $status = 200): Response
    {
        return new Response($status, ['Content-Type' => 'application/json'], \is_array($body) ? json_encode($body, \JSON_THROW_ON_ERROR) : $body);
    }

    protected static function fixture(string $name): string
    {
        return (string) file_get_contents(__DIR__.'/Fixtures/'.$name);
    }

    protected function request(int $index): RequestInterface
    {
        self::assertArrayHasKey($index, $this->history, sprintf('No request #%d was sent.', $index));

        return $this->history[$index]['request'];
    }

    /**
     * @return array<string, string>
     */
    protected static function queryOf(RequestInterface $request): array
    {
        parse_str($request->getUri()->getQuery(), $query);

        return $query;
    }

    /**
     * @return array<string, mixed>
     */
    protected static function jsonBodyOf(RequestInterface $request): array
    {
        return json_decode((string) $request->getBody(), true, 512, \JSON_THROW_ON_ERROR);
    }

    /**
     * Movements page with $count items and the given pagination.
     */
    protected static function movementsPage(int $page, int $totalPages, int $count): Response
    {
        $movements = [];
        for ($i = 0; $i < $count; ++$i) {
            $movements[] = ['referenceOffrePartenaire' => sprintf('P%d-%d', $page, $i), 'statutMouvement' => 'OK_ENREGISTREMENT'];
        }

        return self::jsonResponse([
            'pagination' => ['nbElementsParPage' => $count, 'nbTotalElements' => $totalPages * $count, 'nbTotalPages' => $totalPages, 'pageCourante' => $page],
            'mouvementsRapportSimplifieOTD' => $movements,
        ]);
    }
}
