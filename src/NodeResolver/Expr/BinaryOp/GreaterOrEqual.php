<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr\BinaryOp;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves greater or equal nodes to types.
 */
class GreaterOrEqual extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\BinaryOp\GreaterOrEqual $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\BinaryOp\GreaterOrEqual $node): mixed
    {
        return Type::bool();
    }

    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\BinaryOp\GreaterOrEqual $node Node to resolve.
     * @return mixed
     */
    public function resolveForCondition(Node\Expr\BinaryOp\GreaterOrEqual $node): mixed
    {
        return null;
    }
}
