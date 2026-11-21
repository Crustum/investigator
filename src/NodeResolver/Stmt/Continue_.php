<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Stmt;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use PhpParser\Node;

/**
 * Resolves continue_ nodes to types.
 */
class Continue_ extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Stmt\Continue_ $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Stmt\Continue_ $node): mixed
    {
        return null;
    }
}
