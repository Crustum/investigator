<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\NodeResolver\Shared\ResolvesPropertyFetchesTrait;
use PhpParser\Node;

/**
 * Resolves nullsafe property fetch nodes to types.
 */
class NullsafePropertyFetch extends AbstractResolver
{
    use ResolvesPropertyFetchesTrait;

    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\NullsafePropertyFetch $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\NullsafePropertyFetch $node): mixed
    {
        return $this->resolvePropertyFetch($node);
    }
}
