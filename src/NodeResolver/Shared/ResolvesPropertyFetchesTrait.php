<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Shared;

use Crustum\Investigator\Analysis\Condition;
use Crustum\Investigator\Type\ClassType;
use Crustum\Investigator\Type\Contract\MultiType;
use Crustum\Investigator\Type\Contract\Type as TypeContract;
use Crustum\Investigator\Type\MixedType;
use Crustum\Investigator\Type\StringType;
use Crustum\Investigator\Type\Type;
use Crustum\Investigator\Type\UnionType;
use PhpParser\Node;

/**
 * Resolves property fetches on typed receivers to property types.
 */
trait ResolvesPropertyFetchesTrait
{
    /**
     * Resolve a property, nullsafe property, or static property fetch to a type.
     *
     * @param \PhpParser\Node\Expr\PropertyFetch|\PhpParser\Node\Expr\NullsafePropertyFetch|\PhpParser\Node\Expr\StaticPropertyFetch $node Node to resolve.
     * @return mixed
     */
    protected function resolvePropertyFetch(
        Node\Expr\PropertyFetch|Node\Expr\NullsafePropertyFetch|Node\Expr\StaticPropertyFetch $node,
    ): mixed {
        $type = $node instanceof Node\Expr\StaticPropertyFetch ? $this->from($node->class) : $this->from($node->var);

        if ($type instanceof Condition) {
            $type = $type->type;
        }

        if ($type instanceof UnionType) {
            foreach ($type->types as $type) {
                if ($type instanceof ClassType && $node->name instanceof Node\Identifier) {
                    $result = $this->reflector->propertyType($node->name->name, $type, $node);

                    if ($result !== null) {
                        return $result;
                    }
                }
            }
        }

        if (! $type instanceof ClassType) {
            return Type::mixed();
        }

        if ($node->name instanceof Node\Expr\Variable || $node->name instanceof Node\VarLikeIdentifier) {
            $result = $this->from($node->name);

            if ($result === null || ! Type::is($result, StringType::class) || $result->value === null) {
                return Type::mixed();
            }

            return $this->reflector->propertyType($result->value, $type, $node) ?? Type::mixed();
        }

        if ($node->name instanceof Node\Expr) {
            $nameType = $this->from($node->name);

            if ($nameType instanceof MultiType) {
                return Type::union(...array_map(
                    fn($t) => $this->propertyTypeForName($t, $type, $node),
                    $nameType->getTypes(),
                ));
            }

            if ($nameType instanceof MixedType) {
                return $nameType;
            }

            return $this->reflector->propertyType($nameType->value, $type, $node) ?? Type::mixed();
        }

        return $this->reflector->propertyType($node->name->name, $type, $node) ?? Type::mixed();
    }

    /**
     * Property type for name.
     *
     * @param \Crustum\Investigator\Type\Contract\Type $name Name to resolve.
     * @param \Crustum\Investigator\Type\ClassType|string $class Class name or type.
     * @param \PhpParser\Node $node Node to resolve.
     * @return \Crustum\Investigator\Type\Contract\Type
     */
    protected function propertyTypeForName(TypeContract $name, ClassType|string $class, Node $node): TypeContract
    {
        $propertyName = Type::stringValue($name);

        if ($propertyName === null) {
            return Type::mixed();
        }

        return $this->reflector->propertyType($propertyName, $class, $node) ?? Type::mixed();
    }
}
