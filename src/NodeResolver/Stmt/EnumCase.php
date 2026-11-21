<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Stmt;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use PhpParser\Node;

/**
 * Resolves enum case nodes to types.
 */
class EnumCase extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Stmt\EnumCase $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Stmt\EnumCase $node): mixed
    {
        $this->scope->addCase($node->name->name, $this->from($node->expr));

        return null;
    }
}
