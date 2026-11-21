<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\NodeResolver\Shared\ResolvesMethodCallsTrait;
use PhpParser\Node;

/**
 * Resolves method call nodes to types.
 */
class MethodCall extends AbstractResolver
{
    use ResolvesMethodCallsTrait;

    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\MethodCall $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\MethodCall $node): mixed
    {
        return $this->resolveMethodCall($node);
    }

    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\MethodCall $node Node to resolve.
     * @return mixed
     */
    public function resolveForCondition(Node\Expr\MethodCall $node): mixed
    {
        return $this->resolve($node);
    }
}
