<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Stmt;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use PhpParser\Node;

/**
 * Resolves goto_ nodes to types.
 */
class Goto_ extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Stmt\Goto_ $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Stmt\Goto_ $node): mixed
    {
        return null;
    }
}
