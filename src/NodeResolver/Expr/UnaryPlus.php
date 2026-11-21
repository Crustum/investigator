<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves unary plus nodes to types.
 */
class UnaryPlus extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\UnaryPlus $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\UnaryPlus $node): mixed
    {
        return Type::number();
    }
}
