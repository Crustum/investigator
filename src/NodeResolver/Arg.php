<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver;

use PhpParser\Node;

/**
 * Resolves arg nodes to types.
 */
class Arg extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Arg $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Arg $node): mixed
    {
        return null;
    }
}
