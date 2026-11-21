<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Stmt;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use PhpParser\Node;

/**
 * Resolves trait use nodes to types.
 */
class TraitUse extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Stmt\TraitUse $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Stmt\TraitUse $node): mixed
    {
        foreach ($node->traits as $trait) {
            $this->scope->addTrait($trait->toString());
        }

        return null;
    }
}
