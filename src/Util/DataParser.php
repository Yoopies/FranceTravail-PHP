<?php

declare(strict_types=1);

namespace FranceTravail\Util;

use FranceTravail\Exception\FranceTravailException;

/**
 * Lenient readers for decoded API payloads: missing or null keys become null.
 *
 * @internal
 */
final class DataParser
{
    /**
     * @param array<string, mixed> $data
     */
    public static function string(array $data, string $key): ?string
    {
        $value = $data[$key] ?? null;

        return null === $value || '' === $value ? null : (string) $value;
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function int(array $data, string $key): ?int
    {
        $value = $data[$key] ?? null;

        return is_numeric($value) ? (int) $value : null;
    }

    /**
     * Parses an API timestamp such as "2025-07-28T15:45:27.749Z".
     *
     * @param array<string, mixed> $data
     */
    public static function dateTime(array $data, string $key): ?\DateTimeImmutable
    {
        $value = self::string($data, $key);

        if (null === $value) {
            return null;
        }

        try {
            return new \DateTimeImmutable($value);
        } catch (\Exception $e) {
            throw new FranceTravailException(sprintf('Invalid date "%s" for field "%s".', $value, $key), 0, $e);
        }
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return list<array<string, mixed>>
     */
    public static function list(array $data, string $key): array
    {
        $value = $data[$key] ?? null;

        if (!\is_array($value)) {
            return [];
        }

        return array_values(array_filter($value, 'is_array'));
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>|null
     */
    public static function object(array $data, string $key): ?array
    {
        $value = $data[$key] ?? null;

        return \is_array($value) ? $value : null;
    }
}
