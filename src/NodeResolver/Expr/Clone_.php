<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use PhpParser\Node;

/**
 * Resolves clone_ nodes to types.
 */
class Clone_ extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\Clone_ $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\Clone_ $node): mixed
    {
        return $this->from($node->expr);
    }
}
