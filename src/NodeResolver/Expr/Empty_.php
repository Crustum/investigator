<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr;

use Crustum\Investigator\Analysis\Condition;
use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Type\Contract\Type as TypeContract;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves empty_ nodes to types.
 */
class Empty_ extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\Empty_ $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\Empty_ $node): mixed
    {
        return Type::bool();
    }

    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\Empty_ $node Node to resolve.
     * @return mixed
     */
    public function resolveForCondition(Node\Expr\Empty_ $node): mixed
    {
        $type = $this->from($node->expr);

        if (! $type instanceof Condition) {
            return null;
        }

        return $type
            ->whenTrue(fn($_, TypeContract $type): TypeContract => $type->nullable(true))
            ->whenFalse(fn($_, TypeContract $type): TypeContract => $type->nullable(false))
            ->makeTrue();
    }
}
