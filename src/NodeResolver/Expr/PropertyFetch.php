<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr;

use Crustum\Investigator\Analysis\Condition;
use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\NodeResolver\Shared\ResolvesPropertyFetchesTrait;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves property fetch nodes to types.
 */
class PropertyFetch extends AbstractResolver
{
    use ResolvesPropertyFetchesTrait;

    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\PropertyFetch $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\PropertyFetch $node): mixed
    {
        return $this->resolvePropertyFetch($node) ?? Type::mixed();
    }

    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\PropertyFetch $node Node to resolve.
     * @return mixed
     */
    public function resolveForCondition(Node\Expr\PropertyFetch $node): mixed
    {
        $type = $this->resolve($node);

        return new Condition($node, $type);
    }
}
