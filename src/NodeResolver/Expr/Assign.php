<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr;

use Crustum\Investigator\Analysis\Condition;
use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\NodeResolver\Shared\ResolvesAssignsTrait;
use PhpParser\Node;

/**
 * Resolves assign nodes to types.
 */
class Assign extends AbstractResolver
{
    use ResolvesAssignsTrait;

    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\Assign $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\Assign $node): mixed
    {
        return $this->resolveAssign($node);
    }

    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\Assign $node Node to resolve.
     * @return mixed
     */
    public function resolveForCondition(Node\Expr\Assign $node): mixed
    {
        $this->scope->pauseConditionAnalysis();
        $this->resolve($node);
        $this->scope->resumeConditionAnalysis();

        if (
            $node->var instanceof Node\Expr\Variable
            || $node->var instanceof Node\Expr\PropertyFetch
            || $node->var instanceof Node\Expr\StaticPropertyFetch
        ) {
            $result = $this->from($node->expr) ?? $this->fromOutsideOfCondition($node->expr);

            if ($result === null) {
                return null;
            }

            return new Condition($node->var, $result);
        }

        if ($node->var instanceof Node\Expr\ArrayDimFetch) {
            return new Condition($node->var, $this->from($node->expr));
        }

        return null;
    }
}
