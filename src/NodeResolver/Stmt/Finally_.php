<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Stmt;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use PhpParser\Node;

/**
 * Resolves finally_ nodes to types.
 */
class Finally_ extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Stmt\Finally_ $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Stmt\Finally_ $node): mixed
    {
        return null;
    }
}
