<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use PhpParser\Node;

/**
 * Resolves post dec nodes to types.
 */
class PostDec extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\PostDec $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\PostDec $node): mixed
    {
        return null;
    }
}
