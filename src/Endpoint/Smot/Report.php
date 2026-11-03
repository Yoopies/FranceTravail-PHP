<?php

declare(strict_types=1);

namespace FranceTravail\Endpoint\Smot;

use FranceTravail\Endpoint\AbstractEndpoint;
use FranceTravail\Exception\ApiException;
use FranceTravail\Exception\AuthenticationException;
use FranceTravail\Exception\FranceTravailException;
use FranceTravail\Model\Smot\FileNonCompliance;
use FranceTravail\Model\Smot\FileNonComplianceReport;
use FranceTravail\Model\Smot\Movement;
use FranceTravail\Model\Smot\MovementReport;
use FranceTravail\Model\Smot\Pagination;
use FranceTravail\Model\Smot\ReportRequest;

/**
 * "Rapport" resource of the SMOT API.
 *
 * France Travail recommends calling these reports daily, a few hours after sending the offers file.
 * Results are paginated and sorted by creation date.
 */
class Report extends AbstractEndpoint
{
    public const MOVEMENTS_ENDPOINT = 'rapport/mouvements';
    public const FILE_NON_COMPLIANCES_ENDPOINT = 'rapport/nonConformitesFichiers';

    /**
     * Recommended page size.
     */
    public const DEFAULT_PER_PAGE = 1000;
    public const MAX_PER_PAGE = 10000;

    /**
     * Movements (creation, modification, cancellation) detected while processing offers files, with their anomalies.
     *
     * @throws ApiException
     * @throws AuthenticationException
     * @throws FranceTravailException
     */
    public function movements(ReportRequest $request, int $page = 1, int $perPage = self::DEFAULT_PER_PAGE): MovementReport
    {
        return MovementReport::fromArray($this->fetch(self::MOVEMENTS_ENDPOINT, $request, $page, $perPage));
    }

    /**
     * Iterates over every movement of every page.
     *
     * @throws ApiException
     * @throws AuthenticationException
     * @throws FranceTravailException
     *
     * @return \Generator<int, Movement>
     */
    public function iterateMovements(ReportRequest $request, int $perPage = self::DEFAULT_PER_PAGE): \Generator
    {
        $page = 1;

        do {
            $report = $this->movements($request, $page, $perPage);

            foreach ($report->movements as $movement) {
                yield $movement;
            }

            ++$page;
        } while (!$report->isEmpty() && $this->hasNextPage($report->pagination));
    }

    /**
     * Offers declared non-compliant in the deposited files (structure errors, duplicates), with the rejection reason.
     *
     * @throws ApiException
     * @throws AuthenticationException
     * @throws FranceTravailException
     */
    public function fileNonCompliances(ReportRequest $request, int $page = 1, int $perPage = self::DEFAULT_PER_PAGE): FileNonComplianceReport
    {
        return FileNonComplianceReport::fromArray($this->fetch(self::FILE_NON_COMPLIANCES_ENDPOINT, $request, $page, $perPage));
    }

    /**
     * Iterates over every file non-compliance of every page.
     *
     * @throws ApiException
     * @throws AuthenticationException
     * @throws FranceTravailException
     *
     * @return \Generator<int, FileNonCompliance>
     */
    public function iterateFileNonCompliances(ReportRequest $request, int $perPage = self::DEFAULT_PER_PAGE): \Generator
    {
        $page = 1;

        do {
            $report = $this->fileNonCompliances($request, $page, $perPage);

            foreach ($report->nonCompliances as $nonCompliance) {
                yield $nonCompliance;
            }

            ++$page;
        } while (!$report->isEmpty() && $this->hasNextPage($report->pagination));
    }

    /**
     * @return array<string, mixed>|null
     */
    private function fetch(string $endpoint, ReportRequest $request, int $page, int $perPage): ?array
    {
        if ($page < 1) {
            throw new \InvalidArgumentException('Page must be greater than or equal to 1.');
        }

        if ($perPage < 1 || $perPage > self::MAX_PER_PAGE) {
            throw new \InvalidArgumentException(sprintf('Items per page must be between 1 and %d.', self::MAX_PER_PAGE));
        }

        return $this->client->request(
            'POST',
            $endpoint,
            [
                'nbElementsParPage' => $perPage,
                'pageCourante' => $page,
            ],
            $request->toArray(),
        );
    }

    private function hasNextPage(?Pagination $pagination): bool
    {
        // Without pagination info we cannot know whether more pages exist: stop to avoid an endless loop.
        return null !== $pagination && $pagination->hasNextPage();
    }
}
