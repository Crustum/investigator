<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr\Cast;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves int_ nodes to types.
 */
class Int_ extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\Cast\Int_ $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\Cast\Int_ $node): mixed
    {
        return Type::int();
    }
}
