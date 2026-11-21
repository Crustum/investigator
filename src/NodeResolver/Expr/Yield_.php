<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use PhpParser\Node;

/**
 * Resolves yield_ nodes to types.
 */
class Yield_ extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\Yield_ $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\Yield_ $node): mixed
    {
        return null;
    }
}
