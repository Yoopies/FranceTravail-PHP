<?php

declare(strict_types=1);

namespace FranceTravail\Tests\Model;

use FranceTravail\Model\Smot\ReportRequest;
use PHPUnit\Framework\TestCase;

final class ReportRequestTest extends TestCase
{
    public function testToArrayFormatsDates(): void
    {
        $request = new ReportRequest(new \DateTimeImmutable('2025-03-05 10:00'), new \DateTime('2025-03-06'), [' YOOPIES ']);

        self::assertSame([
            'identifiantsPartenaire' => ['YOOPIES'],
            'dateDebut' => '05/03/2025',
            'dateFin' => '06/03/2025',
        ], $request->toArray());
    }

    public function testPartnerIdsAreOmittedWhenEmpty(): void
    {
        $request = ReportRequest::forDay(new \DateTimeImmutable('2025-03-05'));

        self::assertSame(['dateDebut' => '05/03/2025', 'dateFin' => '05/03/2025'], $request->toArray());
    }

    public function testSameDayWithDifferentTimesIsAccepted(): void
    {
        $request = new ReportRequest(new \DateTimeImmutable('2025-03-05 18:00'), new \DateTimeImmutable('2025-03-05 08:00'));

        self::assertSame('05/03/2025', $request->toArray()['dateFin']);
    }

    public function testEndDateBeforeStartDateIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new ReportRequest(new \DateTimeImmutable('2025-03-05'), new \DateTimeImmutable('2025-03-04'));
    }

    public function testEmptyPartnerIdIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new ReportRequest(new \DateTimeImmutable('2025-03-05'), new \DateTimeImmutable('2025-03-05'), ['']);
    }
}
