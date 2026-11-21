<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Scalar\MagicConst;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves method nodes to types.
 */
class Method extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Scalar\MagicConst\Method $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Scalar\MagicConst\Method $node): mixed
    {
        return Type::string($this->scope->methodName());
    }
}
