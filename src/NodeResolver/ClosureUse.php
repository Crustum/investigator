<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver;

use PhpParser\Node;

/**
 * Resolves closure use nodes to types.
 */
class ClosureUse extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\ClosureUse $node Node to resolve.
     * @return void
     */
    public function resolve(Node\ClosureUse $node): void
    {
        if ($node->byRef) {
            $this->scope->state()->addByReference(
                $node->var,
                $this->from($node->var),
            );
        } else {
            $this->scope->state()->add(
                $node->var,
                $this->from($node->var),
            );
        }
    }
}
