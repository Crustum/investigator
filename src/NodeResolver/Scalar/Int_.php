<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Scalar;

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
     * @param \PhpParser\Node\Scalar\Int_ $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Scalar\Int_ $node): mixed
    {
        return Type::int($node->value);
    }

    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Scalar\Int_ $node Node to resolve.
     * @return mixed
     */
    public function resolveForCondition(Node\Scalar\Int_ $node): mixed
    {
        return $this->resolve($node);
    }
}
