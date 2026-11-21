<?php
declare(strict_types=1);

namespace Crustum\Investigator\Analyzer;

use Crustum\Investigator\Analysis\Scope;
use Crustum\Investigator\Analyzed\ClassLikeResult;
use Crustum\Investigator\Analyzed\IgnoreMarker;
use Crustum\Investigator\Analyzed\MethodResult;
use Crustum\Investigator\Analyzed\PropertyResult;
use Crustum\Investigator\Type\ClassType;
use Crustum\Investigator\Type\Contract\Type as TypeContract;
use Throwable;

/**
 * Everything a dependent can read off an analyzed file, as text.
 *
 * A file's own analysis changes whenever its body does. What its dependents
 * can see is narrower: the classes it declares, their methods, what those
 * methods take and return, and the imports names are resolved against. Two
 * analyses that agree here cannot lead a dependent to a different answer, so
 * this is what a cache entry can be fingerprinted on.
 *
 * The state tracker is left out. It holds the variables of the run that
 * produced the entry, nothing reads it back, and it does not survive
 * re-analysis unchanged.
 */
class Surface
{
    /**
     * Hash what dependents can see of an analyzed scope.
     *
     * @param \Crustum\Investigator\Analysis\Scope $scope Analyzed scope
     * @return string
     */
    public static function hash(Scope $scope): string
    {
        return hash('xxh128', implode("\n", static::lines($scope)));
    }

    /**
     * List what dependents can see of an analyzed scope, one fact per line.
     *
     * Files that record nothing observable, such as enums whose cases are read
     * off PHP's own reflection, hash their bytes instead, so any edit to such
     * a file counts as a change to its surface. Methods and properties are
     * keyed by name, so sorting keeps the hash independent of the order they
     * were recorded in.
     *
     * @param \Crustum\Investigator\Analysis\Scope $scope Analyzed scope
     * @return list<string>
     */
    public static function lines(Scope $scope): array
    {
        $lines = static::scopeLines($scope);
        $result = $scope->result();

        if ($result instanceof MethodResult) {
            $lines = [...$lines, ...static::methodLines('method ' . $result->name(), $result)];
        } elseif ($result instanceof ClassLikeResult) {
            $lines = [...$lines, ...static::classLines($result)];
        } else {
            $lines[] = 'no result, bytes ' . static::fileHash($scope->fullPath());
        }

        sort($lines);

        return $lines;
    }

    /**
     * List what dependents can see of a scope itself.
     *
     * @param \Crustum\Investigator\Analysis\Scope $scope Analyzed scope
     * @return list<string>
     */
    protected static function scopeLines(Scope $scope): array
    {
        $lines = [
            'scope entity ' . ($scope->entityName() ?? '-'),
            'scope method ' . ($scope->methodName() ?? '-'),
            'scope namespace ' . ($scope->namespace() ?? '-'),
            'scope extends ' . implode(',', $scope->extends()),
            'scope implements ' . implode(',', $scope->implements()),
            'scope traits ' . implode(',', $scope->traits()),
        ];

        foreach ($scope->uses() as $alias => $use) {
            $lines[] = 'scope use ' . $alias . ' = ' . $use;
        }

        foreach ($scope->constants() as $name => $type) {
            $lines[] = 'scope constant ' . $name . ' ' . static::describe($type);
        }

        foreach ($scope->parameters() as $name => $type) {
            $lines[] = 'scope parameter ' . $name . ' ' . static::describe($type);
        }

        foreach ($scope->returnTypes() as $index => $type) {
            $lines[] = 'scope return ' . $index . ' ' . static::describe($type);
        }

        foreach ($scope->macros() as $class => $macros) {
            foreach ($macros as $name => $type) {
                $lines[] = 'scope macro ' . $class . '::' . $name . ' ' . static::describe($type);
            }
        }

        foreach ($scope->validationRules() as $key => $rules) {
            $lines[] = 'scope rule ' . $key . ' = ' . json_encode($rules);
        }

        foreach ($scope->getTemplateTags() as $index => $tag) {
            $lines[] = 'scope template ' . $index . ' ' . static::describe($tag);
        }

        $receiver = $scope->getReceiverType();

        if ($receiver instanceof ClassType) {
            $lines[] = 'scope receiver ' . static::describe($receiver);
        }

        return $lines;
    }

    /**
     * List what dependents can see of a class-like result.
     *
     * @param \Crustum\Investigator\Analyzed\ClassLikeResult $result Class-like result
     * @return list<string>
     */
    protected static function classLines(ClassLikeResult $result): array
    {
        $lines = [
            'class ' . $result->name(),
            'namespace ' . ($result->namespace() ?? '-'),
            'entity ' . $result->entityType()->value,
            'extends ' . implode(',', $result->extends()),
            'implements ' . implode(',', $result->implements()),
            'arrayable ' . var_export($result->isArrayable(), true),
        ];

        $lines[] = 'class ignore' . static::ignoreState($result);

        foreach ($result->methods() as $name => $method) {
            $lines = [...$lines, ...static::methodLines('method ' . $name, $method)];
        }

        foreach ($result->properties() as $name => $property) {
            $lines[] = 'property ' . $name . ' ' . $property->visibility . ' ' . static::describe($property->type)
                . ' doc=' . var_export($property->fromDocBlock, true)
                . ' attribute=' . var_export($property->modelAttribute, true)
                . ' relation=' . var_export($property->modelRelation, true)
                . ' readonly=' . var_export($property->readOnly, true)
                . ' writeonly=' . var_export($property->writeOnly, true)
                . static::ignoreState($property);
        }

        foreach ($result->constants() as $name => $constant) {
            $lines[] = 'constant ' . $name . ' ' . static::describe($constant->type);
        }

        return $lines;
    }

    /**
     * List what dependents can see of a method result.
     *
     * @param string $prefix Line prefix
     * @param \Crustum\Investigator\Analyzed\MethodResult $method Method result
     * @return list<string>
     */
    protected static function methodLines(string $prefix, MethodResult $method): array
    {
        $parameters = [];

        foreach ($method->parameters() as $name => $type) {
            $parameters[] = $name . ' ' . static::describe($type);
        }

        $returns = [];

        foreach ($method->returnTypes() as $entry) {
            $returns[] = static::describe($entry['type']);
        }

        $lines = [
            $prefix . ' (' . implode(', ', $parameters) . ') -> ' . implode(' + ', $returns)
                . ' relation=' . var_export($method->isModelRelation(), true)
                . static::ignoreState($method),
        ];

        foreach ($method->validationRules() as $key => $rules) {
            $lines[] = $prefix . ' rule ' . $key . ' = ' . json_encode($rules);
        }

        return $lines;
    }

    /**
     * Describe the ignore state of an analyzed declaration for the surface.
     *
     * An ignore marker takes a declaration out of everything a dependent can
     * read, so putting one on, taking one off, or changing what it is
     * conditional on all move the surface. Whether a condition holds is
     * answered when the marker is read, not when the file was analyzed, so the
     * answer is recorded alongside the condition itself: a run that answers
     * differently sees a different surface.
     *
     * @param \Crustum\Investigator\Analyzed\ClassLikeResult|\Crustum\Investigator\Analyzed\MethodResult|\Crustum\Investigator\Analyzed\PropertyResult $subject Analyzed declaration
     * @return string
     */
    protected static function ignoreState(ClassLikeResult|MethodResult|PropertyResult $subject): string
    {
        $marker = $subject->ignoreMarker();

        if (!$marker instanceof IgnoreMarker) {
            return ' ignored=false';
        }

        return ' ignored=' . var_export($marker->hides(), true)
            . ' unless=' . json_encode($marker->unless)
            . ' when=' . json_encode($marker->when);
    }

    /**
     * Hash a file's bytes, or mark the absence of a file.
     *
     * @param string|null $path File path
     * @return string
     */
    protected static function fileHash(?string $path): string
    {
        if ($path === null || !is_file($path)) {
            return '-';
        }

        $hash = hash_file('xxh128', $path);

        return $hash === false ? '-' : $hash;
    }

    /**
     * Describe a type for the surface.
     *
     * A type that cannot name itself still has to hash to the same thing every
     * time, so the class name stands in for its id.
     *
     * @param mixed $type Type to describe
     * @return string
     */
    protected static function describe(mixed $type): string
    {
        if (!$type instanceof TypeContract) {
            return $type === null ? '-' : get_debug_type($type);
        }

        try {
            $id = $type->id();
        } catch (Throwable) {
            $id = 'unnameable';
        }

        return $type::class . '(' . $id . ')'
            . ($type->isNullable() ? '|null' : '')
            . ($type->isOptional() ? '|optional' : '');
    }
}
