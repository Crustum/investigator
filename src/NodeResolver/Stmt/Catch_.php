<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Stmt;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use PhpParser\Node;

/**
 * Resolves catch_ nodes to types.
 */
class Catch_ extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Stmt\Catch_ $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Stmt\Catch_ $node): mixed
    {
        return null;
    }
}
