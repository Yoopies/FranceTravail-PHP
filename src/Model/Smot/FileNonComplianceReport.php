<?php

declare(strict_types=1);

namespace FranceTravail\Model\Smot;

use FranceTravail\Util\DataParser;

/**
 * One page of the file non-compliances report (ReponseRapportNonConformiteFichierOTD).
 */
final class FileNonComplianceReport
{
    /**
     * @param list<FileNonCompliance> $nonCompliances
     */
    public function __construct(
        public readonly ?Pagination $pagination,
        public readonly array $nonCompliances,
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
                static fn (array $nonCompliance): FileNonCompliance => FileNonCompliance::fromArray($nonCompliance),
                DataParser::list($data, 'nonConformitesRapportOTD'),
            ),
        );
    }

    public function isEmpty(): bool
    {
        return [] === $this->nonCompliances;
    }
}
