<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Stmt;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use PhpParser\Node;

/**
 * Resolves nop nodes to types.
 */
class Nop extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Stmt\Nop $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Stmt\Nop $node): mixed
    {
        return null;
    }
}
