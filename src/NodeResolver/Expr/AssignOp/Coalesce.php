<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr\AssignOp;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use PhpParser\Node;

/**
 * Resolves coalesce nodes to types.
 */
class Coalesce extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\AssignOp\Coalesce $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\AssignOp\Coalesce $node): mixed
    {
        return null;
    }
}
