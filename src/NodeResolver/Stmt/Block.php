<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Stmt;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use PhpParser\Node;

/**
 * Resolves block nodes to types.
 */
class Block extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Stmt\Block $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Stmt\Block $node): mixed
    {
        return null;
    }
}
