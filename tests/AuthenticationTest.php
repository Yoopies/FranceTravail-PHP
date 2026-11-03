<?php

declare(strict_types=1);

namespace FranceTravail\Tests;

use FranceTravail\Exception\ApiException;
use FranceTravail\Exception\AuthenticationException;
use FranceTravail\Exception\FranceTravailException;
use FranceTravail\Model\Smot\ReportRequest;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;

final class AuthenticationTest extends ClientTestCase
{
    private ReportRequest $reportRequest;

    protected function setUp(): void
    {
        $this->reportRequest = ReportRequest::forDay(new \DateTimeImmutable('2025-07-28'));
    }

    public function testTokenRequestIsWellFormed(): void
    {
        $client = $this->createClient(self::tokenResponse(), new Response(204));

        $client->report->movements($this->reportRequest);

        $tokenRequest = $this->request(0);
        self::assertSame('POST', $tokenRequest->getMethod());
        self::assertSame('https', $tokenRequest->getUri()->getScheme());
        self::assertSame('entreprise.francetravail.fr', $tokenRequest->getUri()->getHost());
        self::assertSame('/connexion/oauth2/access_token', $tokenRequest->getUri()->getPath());
        self::assertSame(['realm' => '/partenaire'], self::queryOf($tokenRequest));
        self::assertStringStartsWith('application/x-www-form-urlencoded', $tokenRequest->getHeaderLine('Content-Type'));

        parse_str((string) $tokenRequest->getBody(), $form);
        self::assertSame([
            'grant_type' => 'client_credentials',
            'client_id' => 'my-client-id',
            'client_secret' => 'my-client-secret',
            'scope' => 'suivre-mes-offres-transferees api_suivre-mes-offres-transfereesv1',
        ], $form);

        self::assertSame('Bearer token-1', $this->request(1)->getHeaderLine('Authorization'));
    }

    public function testTokenIsReusedWhileValid(): void
    {
        $client = $this->createClient(self::tokenResponse(), new Response(204), new Response(204));

        $client->report->movements($this->reportRequest);
        $client->report->fileNonCompliances($this->reportRequest);

        self::assertCount(3, $this->history);
        self::assertSame('Bearer token-1', $this->request(2)->getHeaderLine('Authorization'));
    }

    public function testExpiredTokenIsRenewed(): void
    {
        // expires_in below the safety margin: the token is considered expired right away.
        $client = $this->createClient(
            self::tokenResponse('token-1', 10),
            new Response(204),
            self::tokenResponse('token-2'),
            new Response(204),
        );

        $client->report->movements($this->reportRequest);
        $client->report->movements($this->reportRequest);

        self::assertCount(4, $this->history);
        self::assertSame('entreprise.francetravail.fr', $this->request(2)->getUri()->getHost());
        self::assertSame('Bearer token-2', $this->request(3)->getHeaderLine('Authorization'));
    }

    public function testRejectedTokenIsRenewedAndRequestRetriedOnce(): void
    {
        $client = $this->createClient(
            self::tokenResponse('token-1'),
            new Response(401),
            self::tokenResponse('token-2'),
            self::jsonResponse(self::fixture('movements.json')),
        );

        $report = $client->report->movements($this->reportRequest);

        self::assertCount(1, $report->movements);
        self::assertSame('Bearer token-2', $this->request(3)->getHeaderLine('Authorization'));
    }

    public function testSecondUnauthorizedResponseThrows(): void
    {
        $client = $this->createClient(
            self::tokenResponse('token-1'),
            new Response(401),
            self::tokenResponse('token-2'),
            new Response(401, [], '{"message":"Unauthorized"}'),
        );

        try {
            $client->report->movements($this->reportRequest);
            self::fail('ApiException expected');
        } catch (ApiException $e) {
            self::assertNotInstanceOf(AuthenticationException::class, $e);
            self::assertSame(401, $e->getStatusCode());
        }

        self::assertCount(4, $this->history);
    }

    public function testTokenErrorThrowsAuthenticationException(): void
    {
        $client = $this->createClient(self::jsonResponse('{"error":"invalid_client"}', 401));

        try {
            $client->report->movements($this->reportRequest);
            self::fail('AuthenticationException expected');
        } catch (AuthenticationException $e) {
            self::assertSame(401, $e->getStatusCode());
            self::assertSame(['error' => 'invalid_client'], $e->getDecodedResponseBody());
        }
    }

    public function testTokenResponseWithoutAccessTokenThrows(): void
    {
        $client = $this->createClient(self::jsonResponse('{"expires_in":1499}'));

        $this->expectException(AuthenticationException::class);
        $client->report->movements($this->reportRequest);
    }

    public function testNetworkErrorIsWrapped(): void
    {
        $client = $this->createClient();
        $this->mock->append(new ConnectException('Connection refused', new Request('POST', 'https://entreprise.francetravail.fr')));

        $this->expectException(FranceTravailException::class);
        $this->expectExceptionMessage('Connection refused');
        $client->report->movements($this->reportRequest);
    }

    public function testEmptyCredentialsAreRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new \FranceTravail\SmotClient('', 'secret');
    }
}
