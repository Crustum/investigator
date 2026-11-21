<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr\AssignOp;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use PhpParser\Node;

/**
 * Resolves shift left nodes to types.
 */
class ShiftLeft extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\AssignOp\ShiftLeft $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\AssignOp\ShiftLeft $node): mixed
    {
        return null;
    }
}
