<?php

declare(strict_types=1);

namespace FranceTravail\Model\Smot;

/**
 * Report search filters (RequeteRapportOTD), shared by the movements and file non-compliances reports.
 *
 * When both dates are the same day, the whole day is returned.
 */
final class ReportRequest
{
    public const DATE_FORMAT = 'd/m/Y';

    /** @var list<string> */
    private readonly array $partnerIds;

    /**
     * @param \DateTimeInterface $startDate  Search start date (dateDebut)
     * @param \DateTimeInterface $endDate    Search end date (dateFin), must be on or after the start date
     * @param list<string>       $partnerIds Partner codes (identifiantsPartenaire, the "CODE PARTENAIRE" of the offers file).
     *                                       Empty to get every partner of the company.
     */
    public function __construct(
        private readonly \DateTimeInterface $startDate,
        private readonly \DateTimeInterface $endDate,
        array $partnerIds = [],
    ) {
        if ($endDate->format('Ymd') < $startDate->format('Ymd')) {
            throw new \InvalidArgumentException('End date must be on or after start date.');
        }

        foreach ($partnerIds as $partnerId) {
            if (!\is_string($partnerId) || '' === trim($partnerId)) {
                throw new \InvalidArgumentException('Partner ids must be non-empty strings.');
            }
        }

        $this->partnerIds = array_values(array_map('trim', $partnerIds));
    }

    /**
     * Request for a single day.
     *
     * @param list<string> $partnerIds
     */
    public static function forDay(\DateTimeInterface $day, array $partnerIds = []): self
    {
        return new self($day, $day, $partnerIds);
    }

    public function getStartDate(): \DateTimeInterface
    {
        return $this->startDate;
    }

    public function getEndDate(): \DateTimeInterface
    {
        return $this->endDate;
    }

    /**
     * @return list<string>
     */
    public function getPartnerIds(): array
    {
        return $this->partnerIds;
    }

    /**
     * @return array{identifiantsPartenaire?: list<string>, dateDebut: string, dateFin: string}
     */
    public function toArray(): array
    {
        $array = [];

        if ([] !== $this->partnerIds) {
            $array['identifiantsPartenaire'] = $this->partnerIds;
        }

        $array['dateDebut'] = $this->startDate->format(self::DATE_FORMAT);
        $array['dateFin'] = $this->endDate->format(self::DATE_FORMAT);

        return $array;
    }
}
