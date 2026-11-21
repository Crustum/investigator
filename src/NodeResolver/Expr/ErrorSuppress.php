<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use PhpParser\Node;

/**
 * Resolves error suppress nodes to types.
 */
class ErrorSuppress extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\ErrorSuppress $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\ErrorSuppress $node): mixed
    {
        return $this->from($node->expr);
    }
}
