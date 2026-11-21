<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Scalar\MagicConst;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves class_ nodes to types.
 */
class Class_ extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Scalar\MagicConst\Class_ $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Scalar\MagicConst\Class_ $node): mixed
    {
        return Type::from($this->scope->entityName());
    }
}
