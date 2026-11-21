<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr\BinaryOp;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves mod nodes to types.
 */
class Mod extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\BinaryOp\Mod $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\BinaryOp\Mod $node): mixed
    {
        return Type::number();
    }

    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\BinaryOp\Mod $node Node to resolve.
     * @return void
     */
    public function resolveForCondition(Node\Expr\BinaryOp\Mod $node): void
    {
    }
}
