<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves const fetch nodes to types.
 */
class ConstFetch extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\ConstFetch $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\ConstFetch $node): mixed
    {
        return Type::from($node->name->toString());
    }

    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\ConstFetch $node Node to resolve.
     * @return mixed
     */
    public function resolveForCondition(Node\Expr\ConstFetch $node): mixed
    {
        return Type::from($node->name->toString());
    }
}
