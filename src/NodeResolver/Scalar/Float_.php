<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Scalar;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves float_ nodes to types.
 */
class Float_ extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Scalar\Float_ $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Scalar\Float_ $node): mixed
    {
        return Type::float($node->value);
    }
}
