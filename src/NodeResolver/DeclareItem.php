<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver;

use PhpParser\Node;

/**
 * Resolves declare item nodes to types.
 */
class DeclareItem extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\DeclareItem $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\DeclareItem $node): mixed
    {
        return null;
    }
}
