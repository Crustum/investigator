<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr\AssignOp;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use PhpParser\Node;

/**
 * Resolves shift right nodes to types.
 */
class ShiftRight extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\AssignOp\ShiftRight $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\AssignOp\ShiftRight $node): mixed
    {
        return null;
    }
}
