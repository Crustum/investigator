<?php
declare(strict_types=1);

namespace Crustum\Investigator\Analyzer;

use Cake\Datasource\EntityInterface;
use Crustum\Investigator\Analyzed\ClassLikeResult;
use Crustum\Investigator\Type\ArrayShapeType;
use Crustum\Investigator\Type\ArrayType;
use Crustum\Investigator\Type\ClassType;
use Crustum\Investigator\Type\Contract\Type as TypeContract;
use Crustum\Investigator\Type\MixedType;
use JsonSerializable;
use ReflectionClass;
use Throwable;

/**
 * Resolves an entity or data object to its serialized shape.
 */
class ArrayableResolver
{
    /**
     * @param \Crustum\Investigator\Analyzer\Analyzer $analyzer Analyzer.
     */
    public function __construct(
        protected Analyzer $analyzer,
    ) {
    }

    /**
     * Resolve a ClassType to its serialized type if it converts to an array.
     *
     * Uses runtime reflection (`class_implements`) to catch inherited interfaces.
     * Returns null if the class is not resolvable.
     *
     * @param \Crustum\Investigator\Type\Contract\Type $type Type to resolve.
     * @return \Crustum\Investigator\Type\Contract\Type|null
     */
    public function resolve(TypeContract $type): ?TypeContract
    {
        if (! $type instanceof ClassType) {
            return null;
        }

        $className = $type->resolved();

        if (! class_exists($className)) {
            return null;
        }

        try {
            $interfaces = class_implements($className) ?: [];
        } catch (Throwable) {
            return null;
        }

        $isArrayable = in_array(EntityInterface::class, $interfaces, true);
        $isJsonSerializable = in_array(JsonSerializable::class, $interfaces, true);

        if (! $isArrayable && ! $isJsonSerializable) {
            return null;
        }

        try {
            $fileName = new ReflectionClass($className)->getFileName();
        } catch (Throwable) {
            return null;
        }

        if ($fileName === false) {
            return null;
        }

        if (AnalyzedCache::isInProgress($fileName)) {
            AnalyzedCache::noteCycle($fileName);

            return null;
        }

        $analyzed = $this->analyzer->analyzeClass($className)->result();

        if (! $analyzed instanceof ClassLikeResult) {
            return null;
        }

        if ($isArrayable && $analyzed->hasMethod('toArray')) {
            $returnType = $analyzed->getMethod('toArray')->returnType();

            if ($returnType instanceof ArrayType || $returnType instanceof ArrayShapeType) {
                return $this->withNullability($returnType, $type);
            }
        }

        if ($isJsonSerializable && $analyzed->hasMethod('jsonSerialize')) {
            $returnType = $analyzed->getMethod('jsonSerialize')->returnType();

            if (! $returnType instanceof MixedType) {
                return $this->withNullability($returnType, $type);
            }
        }

        return null;
    }

    /**
     * A null object serializes to null. Clone because the return type belongs to the analyzed method.
     *
     * @param \Crustum\Investigator\Type\Contract\Type $returnType Return type.
     * @param \Crustum\Investigator\Type\ClassType $type Class type.
     * @return \Crustum\Investigator\Type\Contract\Type
     */
    protected function withNullability(TypeContract $returnType, ClassType $type): TypeContract
    {
        if (! $type->isNullable() || $returnType->isNullable()) {
            return $returnType;
        }

        return (clone $returnType)->nullable();
    }
}
