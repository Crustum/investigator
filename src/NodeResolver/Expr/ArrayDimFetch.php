<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr;

use Crustum\Investigator\Analysis\Condition;
use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Type\ArrayShapeType;
use Crustum\Investigator\Type\ArrayType;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;
use PhpParser\Node\Expr;

/**
 * Resolves array dim fetch nodes to types.
 */
class ArrayDimFetch extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\ArrayDimFetch $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\ArrayDimFetch $node): mixed
    {
        $var = $this->from($node->var);
        $dim = $node->dim instanceof Expr ? $this->from($node->dim) : Type::int();

        if ($var instanceof Condition) {
            $var = $var->type;
        }

        if (! Type::is($var, ArrayType::class, ArrayShapeType::class)) {
            return Type::mixed();
        }

        if (Type::is($var, ArrayShapeType::class)) {
            return $var->valueType;
        }

        if (property_exists($dim, 'value')) {
            $key = $dim->value;

            if ($key === null) {
                return Type::mixed();
            }

            $type = $var->value[$key] ?? null;

            if ($type === null) {
                return Type::mixed();
            }

            return Type::from($type);
        }

        return Type::mixed();
    }

    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\ArrayDimFetch $node Node to resolve.
     * @return mixed
     */
    public function resolveForCondition(Node\Expr\ArrayDimFetch $node): mixed
    {
        return new Condition($node->var, $this->resolve($node));
    }
}
