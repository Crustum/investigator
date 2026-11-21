<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Stmt\TraitUseAdaptation;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use PhpParser\Node;

/**
 * Resolves alias nodes to types.
 */
class Alias extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Stmt\TraitUseAdaptation\Alias $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Stmt\TraitUseAdaptation\Alias $node): mixed
    {
        return null;
    }
}
