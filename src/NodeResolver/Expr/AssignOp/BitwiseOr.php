<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr\AssignOp;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use PhpParser\Node;

/**
 * Resolves bitwise or nodes to types.
 */
class BitwiseOr extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\AssignOp\BitwiseOr $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\AssignOp\BitwiseOr $node): mixed
    {
        return null;
    }
}
