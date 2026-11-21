<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver;

use PhpParser\Node;

/**
 * Resolves match arm nodes to types.
 */
class MatchArm extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\MatchArm $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\MatchArm $node): mixed
    {
        return null;
    }
}
