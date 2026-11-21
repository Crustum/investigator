<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr\BinaryOp;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves mul nodes to types.
 */
class Mul extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\BinaryOp\Mul $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\BinaryOp\Mul $node): mixed
    {
        return Type::number();
    }
}
