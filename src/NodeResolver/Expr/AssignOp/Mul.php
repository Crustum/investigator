<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr\AssignOp;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use PhpParser\Node;

/**
 * Resolves mul nodes to types.
 */
class Mul extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\AssignOp\Mul $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\AssignOp\Mul $node): mixed
    {
        return null;
    }
}
