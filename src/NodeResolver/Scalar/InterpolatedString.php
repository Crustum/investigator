<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Scalar;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves interpolated string nodes to types.
 */
class InterpolatedString extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Scalar\InterpolatedString $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Scalar\InterpolatedString $node): mixed
    {
        return Type::string();
    }
}
