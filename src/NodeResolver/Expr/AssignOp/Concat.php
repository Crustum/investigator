<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr\AssignOp;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves concat nodes to types.
 */
class Concat extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\AssignOp\Concat $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\AssignOp\Concat $node): mixed
    {
        return Type::string();
    }
}
