<?php

declare(strict_types=1);

namespace FranceTravail\Tests;

use FranceTravail\Exception\ApiException;
use FranceTravail\Model\Smot\Enum\AnomalyType;
use FranceTravail\Model\Smot\Enum\MovementRequestType;
use FranceTravail\Model\Smot\Enum\MovementResultType;
use FranceTravail\Model\Smot\Enum\MovementStatus;
use FranceTravail\Model\Smot\ReportRequest;
use FranceTravail\SmotClient;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;

final class ReportTest extends ClientTestCase
{
    private ReportRequest $reportRequest;

    protected function setUp(): void
    {
        $this->reportRequest = new ReportRequest(
            new \DateTimeImmutable('2025-01-01'),
            new \DateTimeImmutable('2025-12-31'),
            ['FRANCE_TRAVAIL', 'POLE_EMPLOI'],
        );
    }

    public function testMovementsRequestIsWellFormed(): void
    {
        $client = $this->createClient(self::tokenResponse(), self::jsonResponse(self::fixture('movements.json')));

        $client->report->movements($this->reportRequest, 2, 100);

        $request = $this->request(1);
        self::assertSame('POST', $request->getMethod());
        self::assertSame('api.francetravail.io', $request->getUri()->getHost());
        self::assertSame('/partenaire/suivre-mes-offres-transferees/v1/rapport/mouvements', $request->getUri()->getPath());
        self::assertSame(['nbElementsParPage' => '100', 'pageCourante' => '2'], self::queryOf($request));
        self::assertSame('Bearer token-1', $request->getHeaderLine('Authorization'));
        self::assertSame('application/json', $request->getHeaderLine('Accept'));
        self::assertSame('application/json', $request->getHeaderLine('Content-Type'));
        self::assertSame([
            'identifiantsPartenaire' => ['FRANCE_TRAVAIL', 'POLE_EMPLOI'],
            'dateDebut' => '01/01/2025',
            'dateFin' => '31/12/2025',
        ], self::jsonBodyOf($request));
    }

    public function testMovementsResponseIsParsed(): void
    {
        $client = $this->createClient(self::tokenResponse(), self::jsonResponse(self::fixture('movements.json')));

        $report = $client->report->movements($this->reportRequest);

        self::assertNotNull($report->pagination);
        self::assertSame(20, $report->pagination->perPage);
        self::assertSame(45, $report->pagination->totalElements);
        self::assertSame(3, $report->pagination->totalPages);
        self::assertSame(1, $report->pagination->currentPage);
        self::assertTrue($report->pagination->hasNextPage());

        self::assertCount(1, $report->movements);
        $movement = $report->movements[0];
        self::assertEquals(new \DateTimeImmutable('2025-07-28T15:45:27.749Z'), $movement->createdAt);
        self::assertSame(MovementResultType::MODIFICATION, $movement->resultType);
        self::assertSame(MovementRequestType::CREATION, $movement->requestType);
        self::assertSame(MovementStatus::OK_ENREGISTREMENT, $movement->status);
        self::assertSame('OK_ENREGISTREMENT', $movement->rawStatus);
        self::assertSame('ACO_Offres_OFFRE2025_01', $movement->partnerOfferReference);
        self::assertSame('182FBZC', $movement->franceTravailOfferReference);
        self::assertSame('FRANCE_TRAVAIL', $movement->partnerCode);
        self::assertSame('Recruteur (H/F)', $movement->offerTitle);

        self::assertTrue($movement->hasAnomalies());
        $anomaly = $movement->anomalies[0];
        self::assertSame('Echec de traitement de mise en qualité', $anomaly->label);
        self::assertSame(9006, $anomaly->code);
        self::assertSame(AnomalyType::RJT, $anomaly->type);
        self::assertTrue($anomaly->isRejection());
        self::assertSame('Champs : codeTypeExpPro', $anomaly->complement);
    }

    public function testFileNonCompliancesRequestAndResponse(): void
    {
        $client = $this->createClient(self::tokenResponse(), self::jsonResponse(self::fixture('file_non_compliances.json')));

        $report = $client->report->fileNonCompliances($this->reportRequest);

        $request = $this->request(1);
        self::assertSame('POST', $request->getMethod());
        self::assertSame('/partenaire/suivre-mes-offres-transferees/v1/rapport/nonConformitesFichiers', $request->getUri()->getPath());
        self::assertSame(['nbElementsParPage' => '1000', 'pageCourante' => '1'], self::queryOf($request));

        self::assertSame(3, $report->pagination?->totalPages);
        self::assertCount(1, $report->nonCompliances);
        $nonCompliance = $report->nonCompliances[0];
        self::assertEquals(new \DateTimeImmutable('2025-07-28T15:45:27.749Z'), $nonCompliance->fileReceivedAt);
        self::assertSame('ACO_Offres_OFFRE2025_01', $nonCompliance->partnerOfferReference);
        self::assertSame('FRANCE_TRAVAIL', $nonCompliance->partnerCode);
        self::assertNotNull($nonCompliance->anomaly);
        self::assertSame('Donnée obligatoire absente ou donnée invalide : Par_nom', $nonCompliance->anomaly->label);
        self::assertSame(1050, $nonCompliance->anomaly->code);
        self::assertSame(AnomalyType::RJT, $nonCompliance->anomaly->type);
        self::assertSame('Par_nom', $nonCompliance->anomaly->complement);
    }

    public function testNoContentReturnsEmptyReports(): void
    {
        $client = $this->createClient(self::tokenResponse(), new Response(204), new Response(204));

        $movements = $client->report->movements($this->reportRequest);
        $nonCompliances = $client->report->fileNonCompliances($this->reportRequest);

        self::assertTrue($movements->isEmpty());
        self::assertNull($movements->pagination);
        self::assertTrue($nonCompliances->isEmpty());
        self::assertNull($nonCompliances->pagination);
    }

    #[DataProvider('errorStatusProvider')]
    public function testErrorStatusThrowsApiException(int $status): void
    {
        $body = '{"codeErreur":"ERR","message":"Something went wrong"}';
        $client = $this->createClient(self::tokenResponse(), self::jsonResponse($body, $status));

        try {
            $client->report->movements($this->reportRequest);
            self::fail('ApiException expected');
        } catch (ApiException $e) {
            self::assertSame($status, $e->getStatusCode());
            self::assertSame($body, $e->getResponseBody());
            self::assertSame('Something went wrong', $e->getDecodedResponseBody()['message'] ?? null);
        }
    }

    /**
     * @return iterable<array{int}>
     */
    public static function errorStatusProvider(): iterable
    {
        foreach ([400, 403, 408, 500, 504] as $status) {
            yield (string) $status => [$status];
        }
    }

    public function testInvalidJsonThrowsApiException(): void
    {
        $client = $this->createClient(self::tokenResponse(), self::jsonResponse('<html>oops</html>'));

        $this->expectException(ApiException::class);
        $client->report->movements($this->reportRequest);
    }

    public function testIterateMovementsWalksAllPages(): void
    {
        $client = $this->createClient(
            self::tokenResponse(),
            self::movementsPage(1, 3, 2),
            self::movementsPage(2, 3, 2),
            self::movementsPage(3, 3, 1),
        );

        $references = [];
        foreach ($client->report->iterateMovements($this->reportRequest, 2) as $movement) {
            $references[] = $movement->partnerOfferReference;
        }

        self::assertSame(['P1-0', 'P1-1', 'P2-0', 'P2-1', 'P3-0'], $references);
        self::assertCount(4, $this->history);
        self::assertSame('3', self::queryOf($this->request(3))['pageCourante']);
    }

    public function testIterateStopsOnEmptyPage(): void
    {
        $client = $this->createClient(self::tokenResponse(), self::movementsPage(1, 5, 2), new Response(204));

        $movements = iterator_to_array($client->report->iterateMovements($this->reportRequest, 2), false);

        self::assertCount(2, $movements);
        self::assertCount(3, $this->history);
    }

    public function testIterateFileNonCompliances(): void
    {
        $client = $this->createClient(self::tokenResponse(), self::jsonResponse([
            'pagination' => ['nbElementsParPage' => 1000, 'nbTotalElements' => 1, 'nbTotalPages' => 1, 'pageCourante' => 1],
            'nonConformitesRapportOTD' => [['referenceOffrePartenaire' => 'REF-1']],
        ]));

        $nonCompliances = iterator_to_array($client->report->iterateFileNonCompliances($this->reportRequest), false);

        self::assertCount(1, $nonCompliances);
        self::assertSame('REF-1', $nonCompliances[0]->partnerOfferReference);
        self::assertNull($nonCompliances[0]->anomaly);
        self::assertCount(2, $this->history);
    }

    /**
     * @return iterable<string, array{int, int}>
     */
    public static function invalidPaginationProvider(): iterable
    {
        yield 'page 0' => [0, 100];
        yield 'per page 0' => [1, 0];
        yield 'per page above max' => [1, 10001];
    }

    #[DataProvider('invalidPaginationProvider')]
    public function testInvalidPaginationIsRejectedBeforeAnyCall(int $page, int $perPage): void
    {
        $client = $this->createClient();

        try {
            $client->report->movements($this->reportRequest, $page, $perPage);
            self::fail('InvalidArgumentException expected');
        } catch (\InvalidArgumentException) {
        }

        self::assertCount(0, $this->history);
    }

    public function testCustomUrlsAreUsed(): void
    {
        $client = $this->createClient(self::tokenResponse(), new Response(204));
        $client = new SmotClient('id', 'secret', $this->httpClient, 'https://sandbox.example.test/smot/v1/', 'https://auth.example.test/token');

        $client->report->movements($this->reportRequest);

        self::assertSame('auth.example.test', $this->request(0)->getUri()->getHost());
        self::assertSame('/smot/v1/rapport/mouvements', $this->request(1)->getUri()->getPath());
    }
}
