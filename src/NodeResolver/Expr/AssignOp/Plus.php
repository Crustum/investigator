<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr\AssignOp;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use PhpParser\Node;

/**
 * Resolves plus nodes to types.
 */
class Plus extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\AssignOp\Plus $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\AssignOp\Plus $node): mixed
    {
        return null;
    }
}
