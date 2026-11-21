<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves bitwise not nodes to types.
 */
class BitwiseNot extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\BitwiseNot $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\BitwiseNot $node): mixed
    {
        return Type::int();
    }
}
