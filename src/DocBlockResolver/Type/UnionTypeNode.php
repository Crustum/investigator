<?php
declare(strict_types=1);

namespace Crustum\Investigator\DocBlockResolver\Type;

use Crustum\Investigator\DocBlockResolver\AbstractResolver;
use Crustum\Investigator\Type\Type;
use PHPStan\PhpDocParser\Ast;

/**
 * Resolves union type doc block nodes to types.
 */
class UnionTypeNode extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PHPStan\PhpDocParser\Ast\Type\UnionTypeNode $node Node to resolve.
     * @return mixed
     */
    public function resolve(Ast\Type\UnionTypeNode $node): mixed
    {
        return Type::union(...array_map($this->from(...), $node->types));
    }
}
