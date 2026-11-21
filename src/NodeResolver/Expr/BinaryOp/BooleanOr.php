<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr\BinaryOp;

use Crustum\Investigator\Analysis\Condition;
use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves boolean or nodes to types.
 */
class BooleanOr extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\BinaryOp\BooleanOr $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\BinaryOp\BooleanOr $node): mixed
    {
        return Type::bool();
    }

    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\BinaryOp\BooleanOr $node Node to resolve.
     * @return void
     */
    public function resolveForCondition(Node\Expr\BinaryOp\BooleanOr $node): void
    {
        $left = $this->from($node->left);
        $right = $this->from($node->right);

        if ($left instanceof Condition) {
            $this->scope->state()->narrow($left->node, $left->apply(), $node);
        }

        if ($right instanceof Condition) {
            $this->scope->state()->narrow($right->node, $right->apply(), $node);
        }
    }
}
