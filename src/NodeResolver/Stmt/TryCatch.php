<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Stmt;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use PhpParser\Node;

/**
 * Resolves try catch nodes to types.
 */
class TryCatch extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Stmt\TryCatch $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Stmt\TryCatch $node): mixed
    {
        return null;
    }
}
