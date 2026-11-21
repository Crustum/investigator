<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr;

use Crustum\Investigator\Analysis\Condition;
use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves boolean not nodes to types.
 */
class BooleanNot extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\BooleanNot $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\BooleanNot $node): mixed
    {
        return Type::bool();
    }

    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\BooleanNot $node Node to resolve.
     * @return mixed
     */
    public function resolveForCondition(Node\Expr\BooleanNot $node): mixed
    {
        $type = $this->from($node->expr);

        if (! $type instanceof Condition) {
            return null;
        }

        return $type->toggle();
    }
}
