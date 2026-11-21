<?php
declare(strict_types=1);

namespace Crustum\Investigator\Support;

use Cake\Utility\Inflector;
use Crustum\Investigator\Analysis\Scope;
use ReflectionClass;
use ReflectionException;

/**
 * Static helpers for resolving class names found while reading a file.
 */
class Util
{
    /**
     * @var array<string, string>
     */
    protected static array $resolvedClasses = [];

    /**
     * @var array<string, bool>
     */
    protected static array $isClassOrInterface = [];

    /**
     * Whether a value names a class, interface, trait, or enum.
     *
     * PHP matches class names without regard to case, so comparison is done
     * against the declared spelling rather than trusting the lookup alone.
     *
     * @param string $value Value to check
     * @return bool
     */
    public static function isClassOrInterface(string $value): bool
    {
        return self::$isClassOrInterface[$value] ??= self::determineIsClassOrInterface($value);
    }

    /**
     * Check a value against the declaration, with and without autoloading.
     *
     * Asking class_exists() to autoload a name that Composer already pulled in
     * as a namespaced function through "autoload.files" fatals with "cannot
     * redeclare function". An unqualified name cannot reach that file, and
     * bailing out on one would lose the helper functions.
     *
     * @param string $value Value to check
     */
    protected static function determineIsClassOrInterface(string $value): bool
    {
        if (self::isDeclared($value, false)) {
            return self::isSpelledLikeItsDeclaration($value);
        }

        if (str_contains($value, '\\') && (function_exists($value) || defined($value))) {
            return false;
        }

        return self::isDeclared($value, true) && self::isSpelledLikeItsDeclaration($value);
    }

    /**
     * Whether a value is declared as a class-like, with optional autoloading.
     *
     * A lone separator can never name a class, and handing it to the
     * autoloader only produces warnings, so it is rejected up front.
     *
     * @param string $value Value to check
     * @param bool $autoload Whether to trigger the autoloader
     * @return bool
     */
    protected static function isDeclared(string $value, bool $autoload): bool
    {
        if ($value === '' || $value === '\\') {
            return false;
        }

        return class_exists($value, $autoload)
            || interface_exists($value, $autoload)
            || trait_exists($value, $autoload)
            || enum_exists($value, $autoload);
    }

    /**
     * Whether a value is spelled the way its declaration spells it.
     *
     * An alias names a class that is genuinely spelled differently, so it is
     * still a class reference. A name that matches only once case is ignored
     * is not: that is an ordinary string colliding with a class.
     *
     * @param string $value Value to check
     * @return bool
     */
    protected static function isSpelledLikeItsDeclaration(string $value): bool
    {
        if (!class_exists($value) && !interface_exists($value) && !trait_exists($value) && !enum_exists($value)) {
            return false;
        }

        try {
            $declared = new ReflectionClass($value)->getName();
        } catch (ReflectionException) {
            return false;
        }

        $parts = explode('\\', $declared);
        $short = end($parts);

        if ($value === $declared || $value === $short) {
            return true;
        }

        return strcasecmp($value, $declared) !== 0 && strcasecmp($value, $short) !== 0;
    }

    /**
     * Resolve a name found in a file to the class it points at in scope.
     *
     * @param string $value Name as written
     * @param \Crustum\Investigator\Analysis\Scope $scope Scope carrying the imports
     * @return string
     */
    public static function resolveValidClass(string $value, Scope $scope): string
    {
        $value = $scope->getUse($value);

        if (!self::isClassOrInterface($value) && str_contains($value, '\\')) {
            $parts = explode('\\', $value);
            $end = array_pop($parts);
            $value = $scope->getUse($end);
        }

        return $value;
    }

    /**
     * Resolve a class name to its canonical spelling.
     *
     * Framework facades are unwrapped nowhere here; CakePHP has no facades, so
     * the name resolves to itself once it is known to exist.
     *
     * @param string $value Class name to resolve
     * @return string
     */
    public static function resolveClass(string $value): string
    {
        return self::$resolvedClasses[$value] ??= self::resolveClassInternal($value);
    }

    /**
     * Resolve a single class name without the cache.
     *
     * @param string $value Class name to resolve
     * @return string
     */
    protected static function resolveClassInternal(string $value): string
    {
        if (!(class_exists($value) || interface_exists($value) || trait_exists($value) || enum_exists($value))) {
            return $value;
        }

        return $value;
    }

    /**
     * Whether a class is a CakePHP API resource response carrier.
     *
     * The Cake resource model is defined with the P5 resource analyzer, which
     * re-enables this check. Until then no class counts as a resource, so
     * resource-conditional branches stay dormant.
     *
     * @param string $class Class name to check
     * @return bool
     */
    public static function isCakeResource(string $class): bool
    {
        return false;
    }

    /**
     * Parse a pipe-style validation rule segment into name and parameters.
     *
     * Validation rules reach the analyzer as plain strings (`required`,
     * `min:0`). The name is studly-cased the way rule resolvers expect it,
     * and parameters split on commas, except for regex rules where the
     * pattern itself may contain commas.
     *
     * @param string $rule Rule segment, e.g. `min:0`
     * @return array{0: string, 1: list<string>}
     */
    public static function parseValidationRule(string $rule): array
    {
        if (!str_contains($rule, ':')) {
            return [Inflector::camelize($rule), []];
        }

        [$name, $parameters] = explode(':', $rule, 2);
        $name = Inflector::camelize($name);

        if (in_array(strtolower($name), ['regex', 'not_regex', 'notregex'], true)) {
            return [$name, [$parameters]];
        }

        return [$name, explode(',', $parameters)];
    }
}
