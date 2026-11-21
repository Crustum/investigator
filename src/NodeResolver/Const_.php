<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver;

use PhpParser\Node;

/**
 * Resolves const_ nodes to types.
 */
class Const_ extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Const_ $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Const_ $node): mixed
    {
        return null;
    }
}
