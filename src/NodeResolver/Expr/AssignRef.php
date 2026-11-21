<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr;

use Crustum\Investigator\Analysis\Condition;
use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\NodeResolver\Shared\ResolvesAssignsTrait;
use Crustum\Investigator\Result\VariableState;
use PhpParser\Node;

/**
 * Resolves assign ref nodes to types.
 */
class AssignRef extends AbstractResolver
{
    use ResolvesAssignsTrait;

    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\AssignRef $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\AssignRef $node): mixed
    {
        $result = $this->resolveAssign($node);

        if ($result instanceof VariableState) {
            if (property_exists($node->expr, 'name')) {
                $reference = $node->expr->name;
            } else {
                $reference = $this->from($node->expr);
            }

            if (is_string($reference)) {
                $result->addReference($reference);
            }
        }

        return $result;
    }

    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\AssignRef $node Node to resolve.
     * @return mixed
     */
    public function resolveForCondition(Node\Expr\AssignRef $node): mixed
    {
        $this->resolve($node);

        if ($node->var instanceof Node\Expr\Variable) {
            return new Condition($node->var, $this->from($node->expr));
        }

        return null;
    }
}
