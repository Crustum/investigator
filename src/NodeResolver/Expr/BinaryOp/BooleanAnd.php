<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr\BinaryOp;

use Crustum\Investigator\Analysis\Condition;
use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves boolean and nodes to types.
 */
class BooleanAnd extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\BinaryOp\BooleanAnd $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\BinaryOp\BooleanAnd $node): mixed
    {
        return Type::bool();
    }

    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\BinaryOp\BooleanAnd $node Node to resolve.
     * @return void
     */
    public function resolveForCondition(Node\Expr\BinaryOp\BooleanAnd $node): void
    {
        $left = $this->from($node->left);
        $right = $this->from($node->right);

        if ($left instanceof Condition) {
            if ($this->scope->state()->canHandle($left->node)) {
                $this->scope->state()->narrow($left->node, $left->apply(), $node);
            }
        }

        if ($right instanceof Condition) {
            if ($this->scope->state()->canHandle($right->node)) {
                $this->scope->state()->narrow($right->node, $right->apply(), $node);
            }
        }
    }
}
