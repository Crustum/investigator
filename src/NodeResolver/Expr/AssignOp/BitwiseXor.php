<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr\AssignOp;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use PhpParser\Node;

/**
 * Resolves bitwise xor nodes to types.
 */
class BitwiseXor extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\AssignOp\BitwiseXor $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\AssignOp\BitwiseXor $node): mixed
    {
        return null;
    }
}
