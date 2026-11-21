<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Stmt;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use PhpParser\Node;

/**
 * Resolves label nodes to types.
 */
class Label extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Stmt\Label $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Stmt\Label $node): mixed
    {
        return null;
    }
}
