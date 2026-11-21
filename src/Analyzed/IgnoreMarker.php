<?php
declare(strict_types=1);

namespace Crustum\Investigator\Analyzed;

use Crustum\Investigator\Support\Markers;

/**
 * Carries the ignore state parsed off a declaration.
 */
final class IgnoreMarker
{
    /**
     * Declared rather than promoted so that unserializing a marker written by
     * an older version of this class falls back to the defaults instead of
     * leaving a typed property uninitialized.
     *
     * @var array<array-key, mixed>|string|null
     */
    public string|array|null $unless = null;

    /**
     * Declared rather than promoted so that unserializing a marker written by
     * an older version of this class falls back to the defaults instead of
     * leaving a typed property uninitialized.
     *
     * @var array<array-key, mixed>|string|null
     */
    public string|array|null $when = null;

    /**
     * @param array<array-key, mixed>|string|null $unless Keep the declaration while this passes
     * @param array<array-key, mixed>|string|null $when Leave the declaration out while this passes
     */
    public function __construct(
        string|array|null $unless = null,
        string|array|null $when = null,
    ) {
        $this->unless = self::condition($unless);
        $this->when = self::condition($when);
    }

    /**
     * Whether the marker hides its declaration right now.
     *
     * A marker with no condition always hides. Otherwise each condition can
     * only add hiding, never take it away, so combining the two is safe and
     * anything that is not a condition at all leaves nothing behind: it lands
     * here as no condition, which hides. Over-hiding shows up as a type error,
     * while under-hiding ships the thing the marker was put there to hold back.
     *
     * @return bool
     */
    public function hides(): bool
    {
        if ($this->unless === null && $this->when === null) {
            return true;
        }

        if (!Markers::canResolveConditions()) {
            return true;
        }

        if ($this->when !== null && Markers::conditionPasses($this->when)) {
            return true;
        }

        return $this->unless !== null && !Markers::conditionPasses($this->unless);
    }

    /**
     * Normalize a raw condition value.
     *
     * A condition is a config key or a [class, method] callable. Anything else
     * is not a condition, whatever it was written as.
     *
     * @param array<array-key, mixed>|string|null $condition Raw condition value
     * @return array<array-key, mixed>|string|null Normalized condition or null
     */
    protected static function condition(string|array|null $condition): string|array|null
    {
        if (is_string($condition)) {
            return $condition === '' ? null : $condition;
        }

        if (!is_array($condition) || count($condition) !== 2 || !array_is_list($condition)) {
            return null;
        }

        [$class, $method] = $condition;

        if (!is_string($class) || !is_string($method)) {
            return null;
        }

        return [$class, $method];
    }
}
