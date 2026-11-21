<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Name;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use PhpParser\Node;

/**
 * Resolves relative nodes to types.
 */
class Relative extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Name\Relative $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Name\Relative $node): mixed
    {
        return $this->scope->getUse($node->name);
    }
}
