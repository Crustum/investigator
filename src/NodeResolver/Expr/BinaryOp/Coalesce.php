<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr\BinaryOp;

use Crustum\Investigator\Analysis\Condition;
use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves coalesce nodes to types.
 */
class Coalesce extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\BinaryOp\Coalesce $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\BinaryOp\Coalesce $node): mixed
    {
        $left = $this->from($node->left);
        $right = $this->from($node->right);

        if ($left instanceof Condition) {
            $left = $left->apply();
        }

        if ($right instanceof Condition) {
            $right = $right->apply();
        }

        return Type::union($left, $right);
    }

    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\BinaryOp\Coalesce $node Node to resolve.
     * @return mixed
     */
    public function resolveForCondition(Node\Expr\BinaryOp\Coalesce $node): mixed
    {
        return $this->resolve($node);
    }
}
