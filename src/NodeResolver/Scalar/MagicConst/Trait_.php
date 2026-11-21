<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Scalar\MagicConst;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves trait_ nodes to types.
 */
class Trait_ extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Scalar\MagicConst\Trait_ $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Scalar\MagicConst\Trait_ $node): mixed
    {
        return Type::string($this->scope->entityName());
    }
}
