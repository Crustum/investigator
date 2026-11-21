<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Stmt;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use PhpParser\Node;

/**
 * Resolves static_ nodes to types.
 */
class Static_ extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Stmt\Static_ $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Stmt\Static_ $node): mixed
    {
        return null;
    }
}
