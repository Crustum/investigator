<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr\AssignOp;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use PhpParser\Node;

/**
 * Resolves pow nodes to types.
 */
class Pow extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\AssignOp\Pow $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\AssignOp\Pow $node): mixed
    {
        return null;
    }
}
