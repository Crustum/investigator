<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr\AssignOp;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use PhpParser\Node;

/**
 * Resolves minus nodes to types.
 */
class Minus extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\AssignOp\Minus $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\AssignOp\Minus $node): mixed
    {
        return null;
    }
}
