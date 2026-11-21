<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\NodeResolver\Shared\ResolvesPropertyFetchesTrait;
use PhpParser\Node;

/**
 * Resolves static property fetch nodes to types.
 */
class StaticPropertyFetch extends AbstractResolver
{
    use ResolvesPropertyFetchesTrait;

    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\StaticPropertyFetch $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\StaticPropertyFetch $node): mixed
    {
        return $this->resolvePropertyFetch($node);
    }

    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\StaticPropertyFetch $node Node to resolve.
     * @return mixed
     */
    public function resolveForCondition(Node\Expr\StaticPropertyFetch $node): mixed
    {
        return $this->resolve($node);
    }
}
