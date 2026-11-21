<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Stmt;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use PhpParser\Node;

/**
 * Resolves echo_ nodes to types.
 */
class Echo_ extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Stmt\Echo_ $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Stmt\Echo_ $node): mixed
    {
        return null;
    }
}
