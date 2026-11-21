<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use PhpParser\Node;

/**
 * Resolves print_ nodes to types.
 */
class Print_ extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\Print_ $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\Print_ $node): mixed
    {
        return null;
    }
}
