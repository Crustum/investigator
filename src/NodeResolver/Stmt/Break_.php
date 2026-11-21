<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Stmt;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use PhpParser\Node;

/**
 * Resolves break_ nodes to types.
 */
class Break_ extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Stmt\Break_ $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Stmt\Break_ $node): mixed
    {
        return null;
    }
}
