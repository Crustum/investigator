<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Scalar\MagicConst;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves dir nodes to types.
 */
class Dir extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Scalar\MagicConst\Dir $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Scalar\MagicConst\Dir $node): mixed
    {
        return Type::string(dirname($this->scope->fullPath()));
    }
}
