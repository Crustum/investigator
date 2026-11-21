<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use PhpParser\Node;

/**
 * Resolves yield from nodes to types.
 */
class YieldFrom extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\YieldFrom $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\YieldFrom $node): mixed
    {
        return null;
    }
}
