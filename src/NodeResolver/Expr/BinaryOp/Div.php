<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr\BinaryOp;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves div nodes to types.
 */
class Div extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\BinaryOp\Div $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\BinaryOp\Div $node): mixed
    {
        return Type::number();
    }
}
