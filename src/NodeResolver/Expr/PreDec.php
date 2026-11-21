<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use PhpParser\Node;

/**
 * Resolves pre dec nodes to types.
 */
class PreDec extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\PreDec $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\PreDec $node): mixed
    {
        return null;
    }
}
