<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr\Cast;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves unset_ nodes to types.
 */
class Unset_ extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\Cast\Unset_ $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\Cast\Unset_ $node): mixed
    {
        return Type::null();
    }
}
