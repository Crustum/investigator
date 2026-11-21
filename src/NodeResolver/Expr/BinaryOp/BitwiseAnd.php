<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr\BinaryOp;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves bitwise and nodes to types.
 */
class BitwiseAnd extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\BinaryOp\BitwiseAnd $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\BinaryOp\BitwiseAnd $node): mixed
    {
        return Type::int();
    }
}
