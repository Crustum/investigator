<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use PhpParser\Node;

/**
 * Resolves list_ nodes to types.
 */
class List_ extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\List_ $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\List_ $node): mixed
    {
        return null;
    }
}
