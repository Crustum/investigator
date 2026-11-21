<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves shell exec nodes to types.
 */
class ShellExec extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\ShellExec $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\ShellExec $node): mixed
    {
        return Type::mixed();
    }
}
