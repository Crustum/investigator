<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver;

use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves union nodes to types.
 */
class UnionType extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\UnionType $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\UnionType $node): mixed
    {
        return Type::union(
            ...array_map(
                $this->from(...),
                $node->types,
            ),
        );
    }
}
