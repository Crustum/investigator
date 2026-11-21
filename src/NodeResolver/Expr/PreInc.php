<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves pre inc nodes to types.
 */
class PreInc extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\PreInc $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\PreInc $node): mixed
    {
        return Type::int();
    }
}
