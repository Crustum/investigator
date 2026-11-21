<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver;

use PhpParser\Node;

/**
 * Resolves nullable nodes to types.
 */
class NullableType extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\NullableType $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\NullableType $node): mixed
    {
        $type = $this->from($node->type);

        $type->nullable();

        return $type;
    }
}
