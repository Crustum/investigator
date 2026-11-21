<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Stmt;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use PhpParser\Node;

/**
 * Resolves while_ nodes to types.
 */
class While_ extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Stmt\While_ $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Stmt\While_ $node): mixed
    {
        $this->from($node->cond);

        return null;
    }
}
