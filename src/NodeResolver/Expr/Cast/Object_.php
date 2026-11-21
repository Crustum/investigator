<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr\Cast;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves object_ nodes to types.
 */
class Object_ extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\Cast\Object_ $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\Cast\Object_ $node): mixed
    {
        return Type::object();
    }
}
