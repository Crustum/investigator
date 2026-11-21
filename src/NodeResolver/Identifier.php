<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver;

use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves identifier nodes to types.
 */
class Identifier extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Identifier $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Identifier $node): mixed
    {
        return Type::from($node->name);
    }

    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Identifier $node Node to resolve.
     * @return mixed
     */
    public function resolveForCondition(Node\Identifier $node): mixed
    {
        return Type::from($node->name);
    }
}
