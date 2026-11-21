<?php
declare(strict_types=1);

namespace Crustum\Investigator\DocBlockResolver\Type;

use Crustum\Investigator\DocBlockResolver\AbstractResolver;
use Crustum\Investigator\Type\Type;
use PHPStan\PhpDocParser\Ast;

/**
 * Resolves array shape unsealed type doc block nodes to types.
 */
class ArrayShapeUnsealedTypeNode extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PHPStan\PhpDocParser\Ast\Type\ArrayShapeUnsealedTypeNode $node Node to resolve.
     * @return mixed
     */
    public function resolve(Ast\Type\ArrayShapeUnsealedTypeNode $node): mixed
    {
        return Type::arrayShape($this->from($node->keyType), $this->from($node->valueType));
    }
}
