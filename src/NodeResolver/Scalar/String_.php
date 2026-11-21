<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Scalar;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves string_ nodes to types.
 */
class String_ extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Scalar\String_ $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Scalar\String_ $node): mixed
    {
        return Type::string($node->value);
    }

    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Scalar\String_ $node Node to resolve.
     * @return mixed
     */
    public function resolveForCondition(Node\Scalar\String_ $node): mixed
    {
        return Type::string($node->value);
    }
}
