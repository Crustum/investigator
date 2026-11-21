<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver;

use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves var like identifier nodes to types.
 */
class VarLikeIdentifier extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\VarLikeIdentifier $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\VarLikeIdentifier $node): mixed
    {
        return Type::from($node->name);
    }
}
