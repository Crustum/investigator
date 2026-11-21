<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr\Cast;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves void_ nodes to types.
 */
class Void_ extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\Cast\Void_ $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\Cast\Void_ $node): mixed
    {
        return Type::void();
    }
}
