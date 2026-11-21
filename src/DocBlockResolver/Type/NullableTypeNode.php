<?php
declare(strict_types=1);

namespace Crustum\Investigator\DocBlockResolver\Type;

use Crustum\Investigator\DocBlockResolver\AbstractResolver;
use PHPStan\PhpDocParser\Ast;

/**
 * Resolves nullable type doc block nodes to types.
 */
class NullableTypeNode extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PHPStan\PhpDocParser\Ast\Type\NullableTypeNode $node Node to resolve.
     * @return mixed
     */
    public function resolve(Ast\Type\NullableTypeNode $node): mixed
    {
        $type = $this->from($node->type);

        return $type->nullable();
    }
}
