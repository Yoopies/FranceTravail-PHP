<?php

declare(strict_types=1);

namespace FranceTravail\Model\Smot;

use FranceTravail\Model\Smot\Enum\AnomalyType;
use FranceTravail\Util\DataParser;

/**
 * Anomaly attached to a movement (AnomalieMouvementSimplifieeOTD) or to a file non-compliance (AnomalieFichierSimplifieeOTD).
 * Both schemas are identical.
 */
final class Anomaly
{
    /** Typed anomaly type, null when unknown to this SDK version (see $rawType) */
    public readonly ?AnomalyType $type;

    public function __construct(
        /** Public label (libelleAnomalie), e.g. "Echec de traitement de mise en qualité" */
        public readonly ?string $label,
        /** Public anomaly code (codeAnomaliePartenaire), e.g. 9006 */
        public readonly ?int $code,
        /** Anomaly type as returned by the API (typeAnomalie) */
        public readonly ?string $rawType,
        /** Additional details (complement), e.g. "Champs : codeTypeExpPro" */
        public readonly ?string $complement,
    ) {
        $this->type = null === $rawType ? null : AnomalyType::tryFrom($rawType);
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            DataParser::string($data, 'libelleAnomalie'),
            DataParser::int($data, 'codeAnomaliePartenaire'),
            DataParser::string($data, 'typeAnomalie'),
            DataParser::string($data, 'complement'),
        );
    }

    public function isRejection(): bool
    {
        return AnomalyType::RJT === $this->type;
    }
}
