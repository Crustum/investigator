<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr\AssignOp;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use PhpParser\Node;

/**
 * Resolves mod nodes to types.
 */
class Mod extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\AssignOp\Mod $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\AssignOp\Mod $node): mixed
    {
        return null;
    }
}
