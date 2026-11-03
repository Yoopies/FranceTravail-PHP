<?php

declare(strict_types=1);

namespace FranceTravail\Model\Smot;

use FranceTravail\Util\DataParser;

/**
 * One page of the movements report (ReponseRapportMouvementOTD).
 */
final class MovementReport
{
    /**
     * @param list<Movement> $movements
     */
    public function __construct(
        public readonly ?Pagination $pagination,
        public readonly array $movements,
    ) {
    }

    /**
     * @param array<string, mixed>|null $data null for an empty (204) response
     */
    public static function fromArray(?array $data): self
    {
        if (null === $data) {
            return new self(null, []);
        }

        $pagination = DataParser::object($data, 'pagination');

        return new self(
            null === $pagination ? null : Pagination::fromArray($pagination),
            array_map(
                static fn (array $movement): Movement => Movement::fromArray($movement),
                DataParser::list($data, 'mouvementsRapportSimplifieOTD'),
            ),
        );
    }

    public function isEmpty(): bool
    {
        return [] === $this->movements;
    }
}
