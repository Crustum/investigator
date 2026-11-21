<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver;

use PhpParser\Node;

/**
 * Resolves variadic placeholder nodes to types.
 */
class VariadicPlaceholder extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\VariadicPlaceholder $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\VariadicPlaceholder $node): mixed
    {
        return null;
    }
}
