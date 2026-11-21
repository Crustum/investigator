<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use PhpParser\Node;

/**
 * Resolves throw_ nodes to types.
 */
class Throw_ extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\Throw_ $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\Throw_ $node): mixed
    {
        return null;
    }
}
