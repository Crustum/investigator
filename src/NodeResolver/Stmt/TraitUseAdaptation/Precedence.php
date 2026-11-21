<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Stmt\TraitUseAdaptation;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use PhpParser\Node;

/**
 * Resolves precedence nodes to types.
 */
class Precedence extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Stmt\TraitUseAdaptation\Precedence $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Stmt\TraitUseAdaptation\Precedence $node): mixed
    {
        return null;
    }
}
