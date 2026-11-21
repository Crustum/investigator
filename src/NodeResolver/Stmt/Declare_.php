<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Stmt;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use PhpParser\Node;

/**
 * Resolves declare_ nodes to types.
 */
class Declare_ extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Stmt\Declare_ $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Stmt\Declare_ $node): mixed
    {
        return null;
    }
}
