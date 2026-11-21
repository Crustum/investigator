<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\NodeResolver\Shared\ResolvesMethodCallsTrait;
use PhpParser\Node;

/**
 * Resolves nullsafe method call nodes to types.
 */
class NullsafeMethodCall extends AbstractResolver
{
    use ResolvesMethodCallsTrait;

    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\NullsafeMethodCall $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\NullsafeMethodCall $node): mixed
    {
        $result = $this->resolveMethodCall($node);

        return $result->nullable();
    }
}
