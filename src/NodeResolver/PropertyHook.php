<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver;

use PhpParser\Node;

/**
 * Resolves property hook nodes to types.
 */
class PropertyHook extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\PropertyHook $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\PropertyHook $node): mixed
    {
        return null;
    }
}
