<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver;

use PhpParser\Node;

/**
 * Resolves array item nodes to types.
 */
class ArrayItem extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\ArrayItem $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\ArrayItem $node): mixed
    {
        return null;
    }
}
