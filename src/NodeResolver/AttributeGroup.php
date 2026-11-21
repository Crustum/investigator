<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver;

use PhpParser\Node;

/**
 * Resolves attribute group nodes to types.
 */
class AttributeGroup extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\AttributeGroup $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\AttributeGroup $node): mixed
    {
        foreach ($node->attrs as $attribute) {
            $this->from($attribute);
        }

        return null;
    }
}
