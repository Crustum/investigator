<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Stmt;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use PhpParser\Node;

/**
 * Resolves halt compiler nodes to types.
 */
class HaltCompiler extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Stmt\HaltCompiler $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Stmt\HaltCompiler $node): mixed
    {
        return null;
    }
}
