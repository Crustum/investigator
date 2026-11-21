<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr\AssignOp;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use PhpParser\Node;

/**
 * Resolves bitwise and nodes to types.
 */
class BitwiseAnd extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\AssignOp\BitwiseAnd $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\AssignOp\BitwiseAnd $node): mixed
    {
        return null;
    }
}
