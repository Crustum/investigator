<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver;

use Crustum\Investigator\Type\Type;
use PhpParser\Node;
use PhpParser\Node\Expr;

/**
 * Resolves property item nodes to types.
 */
class PropertyItem extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\PropertyItem $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\PropertyItem $node): mixed
    {
        $this->scope->state()->add(
            $node,
            $node->default instanceof Expr ? $this->from($node->default) : Type::null(),
        );

        return null;
    }
}
