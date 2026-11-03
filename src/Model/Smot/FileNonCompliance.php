<?php

declare(strict_types=1);

namespace FranceTravail\Model\Smot;

use FranceTravail\Util\DataParser;

/**
 * Offer declared non-compliant in an offers file, e.g. structure error or duplicate (NonConformiteFichierRapportOTD).
 */
final class FileNonCompliance
{
    public function __construct(
        /** File reception date (dateReceptionFichier) */
        public readonly ?\DateTimeImmutable $fileReceivedAt,
        /** Offer reference in the partner system (referenceOffrePartenaire) */
        public readonly ?string $partnerOfferReference,
        /** Depositing partner code (codePartenaire) */
        public readonly ?string $partnerCode,
        /** Related file anomaly (anomalieNonConformite) */
        public readonly ?Anomaly $anomaly,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $anomaly = DataParser::object($data, 'anomalieNonConformite');

        return new self(
            DataParser::dateTime($data, 'dateReceptionFichier'),
            DataParser::string($data, 'referenceOffrePartenaire'),
            DataParser::string($data, 'codePartenaire'),
            null === $anomaly ? null : Anomaly::fromArray($anomaly),
        );
    }
}
