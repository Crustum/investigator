<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr\BinaryOp;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves plus nodes to types.
 */
class Plus extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\BinaryOp\Plus $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\BinaryOp\Plus $node): mixed
    {
        return Type::int();
    }
}
