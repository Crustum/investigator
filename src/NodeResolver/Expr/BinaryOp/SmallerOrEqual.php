<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr\BinaryOp;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves smaller or equal nodes to types.
 */
class SmallerOrEqual extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\BinaryOp\SmallerOrEqual $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\BinaryOp\SmallerOrEqual $node): mixed
    {
        return Type::bool();
    }

    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\BinaryOp\SmallerOrEqual $node Node to resolve.
     * @return mixed
     */
    public function resolveForCondition(Node\Expr\BinaryOp\SmallerOrEqual $node): mixed
    {
        return null;
    }
}
