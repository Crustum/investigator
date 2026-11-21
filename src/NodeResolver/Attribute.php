<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver;

use PhpParser\Node;

/**
 * Resolves attribute nodes to types.
 */
class Attribute extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Attribute $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Attribute $node): mixed
    {
        $attributeType = $this->from($node->name);

        array_map(
            fn($arg): mixed => $this->from($arg->value),
            $node->args,
        );

        return $attributeType;
    }
}
