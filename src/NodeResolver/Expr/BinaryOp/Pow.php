<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr\BinaryOp;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use PhpParser\Node;

/**
 * Resolves pow nodes to types.
 */
class Pow extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\BinaryOp\Pow $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\BinaryOp\Pow $node): mixed
    {
        return null;
    }
}
