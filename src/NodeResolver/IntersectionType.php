<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver;

use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves intersection nodes to types.
 */
class IntersectionType extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\IntersectionType $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\IntersectionType $node): mixed
    {
        return Type::intersection(
            ...array_map(
                $this->from(...),
                $node->types,
            ),
        );
    }
}
