<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver;

use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves interpolated string part nodes to types.
 */
class InterpolatedStringPart extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\InterpolatedStringPart $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\InterpolatedStringPart $node): mixed
    {
        return Type::string();
    }
}
