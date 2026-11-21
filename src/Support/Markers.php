<?php
declare(strict_types=1);

namespace Crustum\Investigator\Support;

use Crustum\Investigator\Analyzed\IgnoreMarker;
use Crustum\Investigator\Contract\ConditionallyIgnored;
use Crustum\Investigator\Contract\Ignored;
use ReflectionClass;
use ReflectionParameter;
use Throwable;

/**
 * Registry for ignore markers: attributes, doc block tags, and conditions.
 */
class Markers
{
    /**
     * Extra attribute class names treated as ignore markers, for attributes
     * that cannot implement the Ignored contract, such as vendor attributes.
     *
     * @var list<string>
     */
    protected static array $attributes = [];

    /**
     * Doc block and comment tags treated as ignore markers, without the "@".
     *
     * @var list<string>
     */
    protected static array $tags = [];

    /**
     * @var array<string, bool>
     */
    protected static array $resolved = [];

    /**
     * @var array<string, bool>
     */
    protected static array $conditional = [];

    /**
     * @var array<string, list<string>>
     */
    protected static array $constructorParameters = [];

    /**
     * @var callable(string|array<array-key, mixed>): bool|null
     */
    protected static $conditionResolver;

    /**
     * @var array<string, bool>
     */
    protected static array $conditions = [];

    /**
     * Register attribute class names treated as ignore markers.
     *
     * @param string ...$attributes Attribute class names
     * @return void
     */
    public static function registerAttributes(string ...$attributes): void
    {
        static::$attributes = array_values(array_unique([
            ...static::$attributes,
            ...array_map(fn(string $attribute): string => ltrim($attribute, '\\'), $attributes),
        ]));

        static::$resolved = [];
        static::$conditional = [];
    }

    /**
     * Register doc block tags treated as ignore markers.
     *
     * @param string ...$tags Tags without the "@"
     * @return void
     */
    public static function registerTags(string ...$tags): void
    {
        static::$tags = array_values(array_unique([
            ...static::$tags,
            ...array_map(fn(string $tag): string => ltrim($tag, '@'), $tags),
        ]));
    }

    /**
     * Hand over the resolving of marker conditions.
     *
     * The investigator knows what a condition is, not what a config key means.
     *
     * @param callable(string|array<array-key, mixed>): bool|null $resolver Condition resolver
     * @return void
     */
    public static function registerConditionResolver(?callable $resolver): void
    {
        static::$conditionResolver = $resolver;
        static::$conditions = [];
    }

    /**
     * Whether anything is able to answer a condition at all.
     *
     * Without a resolver a condition is unanswerable, which is not the same as failing.
     *
     * @return bool
     */
    public static function canResolveConditions(): bool
    {
        return static::$conditionResolver !== null;
    }

    /**
     * Check a marker condition through the registered resolver.
     *
     * @param array<array-key, mixed>|string|null $condition Config key or [class, method] callable
     * @return bool
     */
    public static function conditionPasses(string|array|null $condition): bool
    {
        if ($condition === null) {
            return false;
        }

        if (static::$conditionResolver === null) {
            return false;
        }

        return static::$conditions[serialize($condition)] ??= (bool)(static::$conditionResolver)($condition);
    }

    /**
     * Whether a class name is an ignore attribute.
     *
     * @param string $class Class name to check
     * @return bool
     */
    public static function isIgnoreAttribute(string $class): bool
    {
        $class = ltrim($class, '\\');

        return static::$resolved[$class] ??= static::resolveIgnoreAttribute($class);
    }

    /**
     * Whether a marker takes conditions at all.
     *
     * An attribute that is unconditional by contract must not be turned off by
     * an argument its class would refuse: nothing is instantiated while reading
     * a file, so the error PHP would raise never happens.
     *
     * @param string $class Class name to check
     * @return bool
     */
    public static function acceptsConditions(string $class): bool
    {
        $class = ltrim($class, '\\');

        return static::$conditional[$class] ??= class_exists($class)
            && is_subclass_of($class, ConditionallyIgnored::class);
    }

    /**
     * Read the name of a positional constructor argument off a marker class.
     *
     * The name a positional argument carries is taken from the marker's own
     * constructor rather than assumed, so the reading of an attribute in a file
     * matches what instantiating it would produce.
     *
     * @param string $class Marker class name
     * @param int $position Argument position
     * @return string|null
     */
    public static function constructorParameterName(string $class, int $position): ?string
    {
        $class = ltrim($class, '\\');

        if (!isset(static::$constructorParameters[$class])) {
            try {
                $parameters = class_exists($class) || interface_exists($class) || trait_exists($class)
                    ? new ReflectionClass($class)->getConstructor()?->getParameters() ?? []
                    : [];
            } catch (Throwable) {
                $parameters = [];
            }

            static::$constructorParameters[$class] = array_map(
                fn(ReflectionParameter $parameter): string => $parameter->getName(),
                $parameters,
            );
        }

        return static::$constructorParameters[$class][$position] ?? null;
    }

    /**
     * Whether a comment carries a registered ignore tag.
     *
     * @param string $comment Comment text
     * @return bool
     */
    public static function commentHasIgnoreTag(string $comment): bool
    {
        return array_any(static::$tags, fn(string $tag): bool => preg_match('/@' . preg_quote($tag, '/') . '\b/i', $comment) === 1);
    }

    /**
     * Find every comment in a file carrying an ignore tag, with the byte range it spans.
     *
     * @param string $code File contents
     * @return list<array{pos: int, end: int, line: int}>
     */
    public static function markerRanges(string $code): array
    {
        if (static::$tags === []) {
            return [];
        }

        $tags = implode('|', array_map(fn(string $tag): string => preg_quote($tag, '/'), static::$tags));

        if (!preg_match_all('/(?:\/\/|#|\/\*+|\*)[^\n]*?@(?:' . $tags . ')\b/i', $code, $matches, PREG_OFFSET_CAPTURE)) {
            return [];
        }

        return array_map(fn(array $match): array => [
            'pos' => $match[1],
            'end' => $match[1] + strlen($match[0]),
            'line' => substr_count($code, "\n", 0, $match[1]) + 1,
        ], $matches[0]);
    }

    /**
     * Whether an array key at a byte offset is ignored.
     *
     * A key counts as ignored when the closest preceding marker ends before
     * the key and only whitespace, commas, or brackets sit between them.
     *
     * @param string $code File contents
     * @param int $keyPos Byte offset of the key
     * @return bool
     */
    public static function isIgnoredKey(string $code, int $keyPos): bool
    {
        $markers = static::markerRanges($code);
        $candidate = null;
        foreach ($markers as $marker) {
            if ($marker['end'] <= $keyPos && ($candidate === null || $marker['end'] > $candidate['end'])) {
                $candidate = $marker;
            }
        }

        if ($candidate === null) {
            return false;
        }

        $between = substr($code, $candidate['end'], $keyPos - $candidate['end']);

        return preg_match('/^[\s,\[\]\(\)]*$/', $between) === 1;
    }

    /**
     * Find every comment in a file carrying an ignore tag, with the byte offset it starts at.
     *
     * @param string $code File contents
     * @return list<array{pos: int, line: int}>
     */
    public static function markerComments(string $code): array
    {
        if (static::$tags === []) {
            return [];
        }

        $tags = implode('|', array_map(fn(string $tag): string => preg_quote($tag, '/'), static::$tags));

        if (!preg_match_all('/(?:\/\/|#|\/\*+|\*)[^\n]*?@(?:' . $tags . ')\b/i', $code, $matches, PREG_OFFSET_CAPTURE)) {
            return [];
        }

        return array_map(fn(array $match): array => [
            'pos' => $match[1],
            'line' => substr_count($code, "\n", 0, $match[1]) + 1,
        ], $matches[0]);
    }

    /**
     * Read the marker off a declaration through reflection.
     *
     * Used for members the file being analyzed does not declare itself, such
     * as one reached through a trait or a parent class.
     *
     * @param \ReflectionClass<object>|\ReflectionClassConstant|\ReflectionEnum<object>|\ReflectionEnumBackedCase<object, int|string>|\ReflectionEnumUnitCase<object>|\ReflectionMethod|\ReflectionProperty $reflection Declaration to read
     * @return \Crustum\Investigator\Analyzed\IgnoreMarker|null
     */
    public static function fromReflection(object $reflection): ?IgnoreMarker
    {
        foreach ($reflection->getAttributes() as $attribute) {
            if (!static::isIgnoreAttribute($attribute->getName())) {
                continue;
            }

            try {
                $instance = $attribute->newInstance();
            } catch (Throwable) {
                return new IgnoreMarker();
            }

            return $instance instanceof ConditionallyIgnored
                ? new IgnoreMarker($instance->unless(), $instance->when())
                : new IgnoreMarker();
        }

        $docBlock = $reflection->getDocComment();

        return $docBlock !== false && static::commentHasIgnoreTag($docBlock)
            ? new IgnoreMarker()
            : null;
    }

    /**
     * Reset every registration, resolver, and cache.
     *
     * @return void
     */
    public static function reset(): void
    {
        static::$attributes = [];
        static::$tags = [];
        static::$resolved = [];
        static::$conditional = [];
        static::$constructorParameters = [];
        static::$conditionResolver = null;
        static::$conditions = [];
    }

    /**
     * Check a class name against the contract and the registered names.
     *
     * @param string $class Class name to check
     * @return bool
     */
    protected static function resolveIgnoreAttribute(string $class): bool
    {
        if (in_array($class, static::$attributes, true)) {
            return true;
        }

        return (class_exists($class) || interface_exists($class))
            && is_subclass_of($class, Ignored::class);
    }
}
