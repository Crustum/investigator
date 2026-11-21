<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr\BinaryOp;

use Crustum\Investigator\Analysis\Condition;
use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Result\VariableState;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;
use PhpParser\Node\Expr\Variable;

/**
 * Resolves identical nodes to types.
 */
class Identical extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\BinaryOp\Identical $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\BinaryOp\Identical $node): mixed
    {
        return Type::bool();
    }

    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\BinaryOp\Identical $node Node to resolve.
     * @return mixed
     */
    public function resolveForCondition(Node\Expr\BinaryOp\Identical $node): mixed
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
            $results = array_map($this->fromOutsideOfCondition(...), $other);

            foreach ($results as $index => $result) {
                if ($result instanceof VariableState) {
                    return new Condition($other[$index], $result->type());
                }
            }

            return null;
        }

        $type = $this->fromOutsideOfCondition($other[0]);

        if ($type === null) {
            return null;
        }

        if ($type instanceof VariableState) {
            return new Condition($variable, $type->type());
        }

        return new Condition($variable, $type);
    }
}
