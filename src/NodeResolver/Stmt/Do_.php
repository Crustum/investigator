<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Stmt;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use PhpParser\Node;

/**
 * Resolves do_ nodes to types.
 */
class Do_ extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Stmt\Do_ $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Stmt\Do_ $node): mixed
    {
        return null;
    }
}
