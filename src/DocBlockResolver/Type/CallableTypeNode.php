<?php
declare(strict_types=1);

namespace Crustum\Investigator\DocBlockResolver\Type;

use Crustum\Investigator\DocBlockResolver\AbstractResolver;
use Crustum\Investigator\Type\Type;
use PHPStan\PhpDocParser\Ast;

/**
 * Resolves callable type doc block nodes to types.
 */
class CallableTypeNode extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PHPStan\PhpDocParser\Ast\Type\CallableTypeNode $node Node to resolve.
     * @return mixed
     */
    public function resolve(Ast\Type\CallableTypeNode $node): mixed
    {
        $params = array_map($this->from(...), $node->parameters);

        return Type::callable($params, $this->from($node->returnType));
    }
}
