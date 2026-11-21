<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Stmt;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use PhpParser\Node;

/**
 * Resolves case_ nodes to types.
 */
class Case_ extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Stmt\Case_ $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Stmt\Case_ $node): mixed
    {
        return null;
    }
}
