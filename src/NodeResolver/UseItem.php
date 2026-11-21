<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver;

use PhpParser\Node;

/**
 * Resolves use item nodes to types.
 */
class UseItem extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\UseItem $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\UseItem $node): mixed
    {
        return null;
    }
}
