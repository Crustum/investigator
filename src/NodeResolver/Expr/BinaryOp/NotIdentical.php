<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr\BinaryOp;

use Crustum\Investigator\Analysis\Condition;
use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;
use PhpParser\Node\Expr\Variable;

/**
 * Resolves not identical nodes to types.
 */
class NotIdentical extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\BinaryOp\NotIdentical $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\BinaryOp\NotIdentical $node): mixed
    {
        return Type::bool();
    }

    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\BinaryOp\NotIdentical $node Node to resolve.
     * @return mixed
     */
    public function resolveForCondition(Node\Expr\BinaryOp\NotIdentical $node): mixed
    {
        $left = $node->left;
        $right = $node->right;

        if ($left instanceof Node\Expr\Variable && $right instanceof Node\Expr\Variable) {
            return null;
        }

        $variable = null;
        $other = [];

        if ($left instanceof Node\Expr\Variable) {
            $variable = $left;
            $other = [$right];
        } elseif ($right instanceof Node\Expr\Variable) {
            $variable = $right;
            $other = [$left];
        } else {
            $other = [$left, $right];
        }

        if (!$variable instanceof Variable) {
            return null;
        }

        foreach ($other as $o) {
            if ($o instanceof Node\Expr\ConstFetch) {
                $type = $this->fromOutsideOfCondition($o);

                if ($type === null) {
                    return null;
                }

                return new Condition($variable, $type);
            }
        }

        return null;
    }
}
