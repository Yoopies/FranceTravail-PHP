<?php

declare(strict_types=1);

namespace FranceTravail\Tests\Model;

use FranceTravail\Exception\FranceTravailException;
use FranceTravail\Model\Smot\Movement;
use FranceTravail\Model\Smot\MovementReport;
use PHPUnit\Framework\TestCase;

final class MovementTest extends TestCase
{
    public function testUnknownEnumValuesAreKeptRaw(): void
    {
        $movement = Movement::fromArray([
            'statutMouvement' => 'OK_NEW_STEP',
            'typeMouvementDemande' => 'SOMETHING_NEW',
            'listeAnomaliesMouvementSimplifieesOTD' => [['typeAnomalie' => 'XYZ']],
        ]);

        self::assertNull($movement->status);
        self::assertSame('OK_NEW_STEP', $movement->rawStatus);
        self::assertNull($movement->requestType);
        self::assertSame('SOMETHING_NEW', $movement->rawRequestType);
        self::assertNull($movement->anomalies[0]->type);
        self::assertSame('XYZ', $movement->anomalies[0]->rawType);
    }

    public function testMissingAndNullFieldsAreTolerated(): void
    {
        $movement = Movement::fromArray(['typeMouvementResultat' => null]);

        self::assertNull($movement->createdAt);
        self::assertNull($movement->resultType);
        self::assertNull($movement->rawResultType);
        self::assertNull($movement->offerTitle);
        self::assertSame([], $movement->anomalies);
        self::assertFalse($movement->hasAnomalies());
    }

    public function testReportWithoutPagination(): void
    {
        $report = MovementReport::fromArray(['mouvementsRapportSimplifieOTD' => [[], 'not-an-object']]);

        self::assertNull($report->pagination);
        self::assertCount(1, $report->movements);
    }

    public function testInvalidDateThrows(): void
    {
        $this->expectException(FranceTravailException::class);
        Movement::fromArray(['dateCreationMouvement' => 'not a date']);
    }
}
