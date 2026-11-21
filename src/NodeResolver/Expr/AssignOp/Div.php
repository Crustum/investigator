<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr\AssignOp;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use PhpParser\Node;

/**
 * Resolves div nodes to types.
 */
class Div extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\AssignOp\Div $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\AssignOp\Div $node): mixed
    {
        return null;
    }
}
