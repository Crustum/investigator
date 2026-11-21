<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr\Cast;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves bool_ nodes to types.
 */
class Bool_ extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\Cast\Bool_ $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\Cast\Bool_ $node): mixed
    {
        return Type::bool();
    }
}
