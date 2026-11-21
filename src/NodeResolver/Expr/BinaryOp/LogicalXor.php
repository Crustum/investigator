<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr\BinaryOp;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves logical xor nodes to types.
 */
class LogicalXor extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\BinaryOp\LogicalXor $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\BinaryOp\LogicalXor $node): mixed
    {
        return Type::bool();
    }
}
