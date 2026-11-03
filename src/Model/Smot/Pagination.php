<?php

declare(strict_types=1);

namespace FranceTravail\Model\Smot;

use FranceTravail\Util\DataParser;

/**
 * Pagination properties (PaginationES).
 */
final class Pagination
{
    public function __construct(
        /** Requested max number of items per page (nbElementsParPage) */
        public readonly ?int $perPage,
        /** Total number of matching items (nbTotalElements) */
        public readonly ?int $totalElements,
        /** Total number of pages (nbTotalPages) */
        public readonly ?int $totalPages,
        /** Current page, starting at 1 (pageCourante) */
        public readonly ?int $currentPage,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            DataParser::int($data, 'nbElementsParPage'),
            DataParser::int($data, 'nbTotalElements'),
            DataParser::int($data, 'nbTotalPages'),
            DataParser::int($data, 'pageCourante'),
        );
    }

    public function hasNextPage(): bool
    {
        return null !== $this->currentPage && null !== $this->totalPages && $this->currentPage < $this->totalPages;
    }
}
