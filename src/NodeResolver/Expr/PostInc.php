<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves post inc nodes to types.
 */
class PostInc extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\PostInc $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\PostInc $node): mixed
    {
        return Type::int();
    }
}
