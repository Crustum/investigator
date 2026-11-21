<?php
declare(strict_types=1);

namespace Crustum\Investigator\Support;

use Throwable;

/**
 * Measures the memory footprint of cached values.
 */
class MemoryProfiler
{
    /**
     * Measure a value with serialization, JSON, and structural analysis.
     *
     * @param mixed $value Value to measure
     * @return array{serialized_bytes: int, serialized_mb: float, json_bytes: int, json_mb: float, structure: array<string, mixed>, human_readable: string}
     */
    public static function measure(mixed $value): array
    {
        $serialized = static::safeSerialize($value);
        $serializedSize = $serialized ? strlen($serialized) : 0;

        try {
            $json = json_encode($value, JSON_PARTIAL_OUTPUT_ON_ERROR);
            $jsonSize = $json === false ? 0 : strlen($json);
        } catch (Throwable) {
            $jsonSize = 0;
        }

        $structure = static::analyzeStructure($value);

        return [
            'serialized_bytes' => $serializedSize,
            'serialized_mb' => round($serializedSize / 1024 / 1024, 3),
            'json_bytes' => $jsonSize,
            'json_mb' => round($jsonSize / 1024 / 1024, 3),
            'structure' => $structure,
            'human_readable' => static::formatBytes($serializedSize),
        ];
    }

    /**
     * Measure each entry of an array cache.
     *
     * @param array<array-key, mixed> $array Cache entries
     * @return array{entries: int, total_bytes: int, total_mb: float, avg_bytes: int|float, avg_formatted: string, largest_entries: list<array>}
     */
    public static function measureArray(array $array): array
    {
        $totalSize = 0;
        $entries = count($array);
        $breakdown = [];

        foreach ($array as $key => $value) {
            $size = strlen(static::safeSerialize($value));
            $totalSize += $size;
            $breakdown[] = [
                'key' => static::truncate($key, 50),
                'type' => static::getType($value),
                'size' => $size,
                'size_formatted' => static::formatBytes($size),
            ];
        }

        usort($breakdown, fn(array $a, array $b): int => $b['size'] <=> $a['size']);

        return [
            'entries' => $entries,
            'total_bytes' => $totalSize,
            'total_mb' => round($totalSize / 1024 / 1024, 3),
            'avg_bytes' => $entries > 0 ? round($totalSize / $entries) : 0,
            'avg_formatted' => $entries > 0 ? static::formatBytes($totalSize / $entries) : '0 B',
            'largest_entries' => array_slice($breakdown, 0, 10),
        ];
    }

    /**
     * Compare the sizes of several named caches.
     *
     * @param array<string, mixed> $caches Caches keyed by name
     * @return array<string, array<string, mixed>>
     */
    public static function compareCaches(array $caches): array
    {
        $results = [];
        $total = 0;

        foreach ($caches as $name => $cache) {
            $size = is_array($cache)
                ? strlen(static::safeSerialize($cache))
                : strlen(static::safeSerialize([$cache]));

            $results[$name] = [
                'entries' => is_array($cache) ? count($cache) : 1,
                'bytes' => $size,
                'formatted' => static::formatBytes($size),
                'mb' => round($size / 1024 / 1024, 3),
            ];

            $total += $size;
        }

        foreach ($results as $name => $data) {
            $results[$name]['percentage'] = $total > 0
                ? round($data['bytes'] / $total * 100, 2) . '%'
                : '0%';
        }

        $results['_total'] = [
            'bytes' => $total,
            'formatted' => static::formatBytes($total),
            'mb' => round($total / 1024 / 1024, 3),
        ];

        return $results;
    }

    /**
     * Serialize a value, returning an empty string when it cannot be serialized.
     *
     * @param mixed $value Value to serialize
     * @return string
     */
    protected static function safeSerialize(mixed $value): string
    {
        try {
            return serialize($value);
        } catch (Throwable) {
            return '';
        }
    }

    /**
     * Describe the structure of a value.
     *
     * @param mixed $value Value to describe
     * @return array<string, mixed>
     */
    protected static function analyzeStructure(mixed $value): array
    {
        if (is_array($value)) {
            return [
                'type' => 'array',
                'count' => count($value),
                'depth' => static::getArrayDepth($value),
            ];
        }

        if (is_object($value)) {
            return [
                'type' => 'object',
                'class' => $value::class,
                'properties' => count(get_object_vars($value)),
            ];
        }

        if (is_string($value)) {
            return [
                'type' => 'string',
                'length' => strlen($value),
            ];
        }

        return [
            'type' => gettype($value),
        ];
    }

    /**
     * Measure the nesting depth of an array.
     *
     * @param array<array-key, mixed> $array Array to measure
     * @return int
     */
    protected static function getArrayDepth(array $array): int
    {
        $maxDepth = 1;

        foreach ($array as $value) {
            if (is_array($value)) {
                $depth = static::getArrayDepth($value) + 1;
                $maxDepth = max($maxDepth, $depth);
            }
        }

        return $maxDepth;
    }

    /**
     * Describe the type of a value.
     *
     * @param mixed $value Value to describe
     * @return string
     */
    protected static function getType(mixed $value): string
    {
        if (is_object($value)) {
            return $value::class;
        }

        if (is_array($value)) {
            return 'array[' . count($value) . ']';
        }

        return gettype($value);
    }

    /**
     * Truncate a string with an ellipsis.
     *
     * @param mixed $str Value to truncate
     * @param int $length Maximum length
     * @return string
     */
    protected static function truncate(mixed $str, int $length): string
    {
        $str = (string)$str;

        if (strlen($str) <= $length) {
            return $str;
        }

        return substr($str, 0, $length - 3) . '...';
    }

    /**
     * Format a byte count for humans.
     *
     * @param float|int $bytes Byte count
     * @return string
     */
    protected static function formatBytes(int|float $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= 1 << 10 * (int)$pow;

        return round($bytes, 2) . ' ' . $units[(int)$pow];
    }
}
