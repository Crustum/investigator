<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Stmt;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use PhpParser\Node;

/**
 * Resolves inline h t m l nodes to types.
 */
class InlineHTML extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Stmt\InlineHTML $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Stmt\InlineHTML $node): mixed
    {
        return null;
    }
}
