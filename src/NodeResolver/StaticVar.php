<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver;

use Crustum\Investigator\Type\Type;
use PhpParser\Node;
use PhpParser\Node\Expr;

/**
 * Resolves static var nodes to types.
 */
class StaticVar extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\StaticVar $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\StaticVar $node): mixed
    {
        $type = $node->default instanceof Expr ? $this->from($node->default) : Type::mixed();

        $this->scope->state()->add($node, $type);

        return $type;
    }
}
