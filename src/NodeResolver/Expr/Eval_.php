<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use PhpParser\Node;

/**
 * Resolves eval_ nodes to types.
 */
class Eval_ extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\Eval_ $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\Eval_ $node): mixed
    {
        return null;
    }
}
