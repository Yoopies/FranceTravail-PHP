<?php

declare(strict_types=1);

namespace FranceTravail\Model\Smot;

use FranceTravail\Model\Smot\Enum\MovementRequestType;
use FranceTravail\Model\Smot\Enum\MovementResultType;
use FranceTravail\Model\Smot\Enum\MovementStatus;
use FranceTravail\Util\DataParser;

/**
 * Movement detected while processing an offers file (MouvementRapportSimplifieOTD).
 *
 * Enum-backed fields are exposed twice: the raw API string ($rawXxx) and a typed enum ($xxx),
 * the latter being null when the value is unknown to this SDK version.
 */
final class Movement
{
    public readonly ?MovementResultType $resultType;

    public readonly ?MovementRequestType $requestType;

    public readonly ?MovementStatus $status;

    /**
     * @param list<Anomaly> $anomalies
     */
    public function __construct(
        /** Movement creation date (dateCreationMouvement) */
        public readonly ?\DateTimeImmutable $createdAt,
        /** Result type (typeMouvementResultat), may be null, usually on error */
        public readonly ?string $rawResultType,
        /** Request type (typeMouvementDemande) */
        public readonly ?string $rawRequestType,
        /** Processing status (statutMouvement) */
        public readonly ?string $rawStatus,
        /** Offer reference in the partner system (referenceOffrePartenaire) */
        public readonly ?string $partnerOfferReference,
        /** Offer reference in the France Travail system (referenceOffreFT) */
        public readonly ?string $franceTravailOfferReference,
        /** Depositing partner code (codePartenaire) */
        public readonly ?string $partnerCode,
        /** Offer title (intituleOffre) */
        public readonly ?string $offerTitle,
        /** Anomalies raised for this movement (listeAnomaliesMouvementSimplifieesOTD) */
        public readonly array $anomalies = [],
    ) {
        $this->resultType = null === $rawResultType ? null : MovementResultType::tryFrom($rawResultType);
        $this->requestType = null === $rawRequestType ? null : MovementRequestType::tryFrom($rawRequestType);
        $this->status = null === $rawStatus ? null : MovementStatus::tryFrom($rawStatus);
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            DataParser::dateTime($data, 'dateCreationMouvement'),
            DataParser::string($data, 'typeMouvementResultat'),
            DataParser::string($data, 'typeMouvementDemande'),
            DataParser::string($data, 'statutMouvement'),
            DataParser::string($data, 'referenceOffrePartenaire'),
            DataParser::string($data, 'referenceOffreFT'),
            DataParser::string($data, 'codePartenaire'),
            DataParser::string($data, 'intituleOffre'),
            array_map(
                static fn (array $anomaly): Anomaly => Anomaly::fromArray($anomaly),
                DataParser::list($data, 'listeAnomaliesMouvementSimplifieesOTD'),
            ),
        );
    }

    public function hasAnomalies(): bool
    {
        return [] !== $this->anomalies;
    }
}
