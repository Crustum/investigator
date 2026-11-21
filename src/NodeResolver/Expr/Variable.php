<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr;

use Crustum\Investigator\Analysis\Condition;
use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves variable nodes to types.
 */
class Variable extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\Variable $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\Variable $node): mixed
    {
        if (! $node->name instanceof Node\Expr\Variable) {
            return $this->scope->state()->getAtLine($node)?->type() ?? Type::mixed();
        }

        return Type::mixed();
    }

    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\Variable $node Node to resolve.
     * @return mixed
     */
    public function resolveForCondition(Node\Expr\Variable $node): mixed
    {
        return Condition::from($node, $this->resolve($node));
    }
}
