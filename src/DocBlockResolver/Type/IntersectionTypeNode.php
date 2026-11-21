<?php
declare(strict_types=1);

namespace Crustum\Investigator\DocBlockResolver\Type;

use Crustum\Investigator\DocBlockResolver\AbstractResolver;
use Crustum\Investigator\Type\Type;
use PHPStan\PhpDocParser\Ast;

/**
 * Resolves intersection type doc block nodes to types.
 */
class IntersectionTypeNode extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PHPStan\PhpDocParser\Ast\Type\IntersectionTypeNode $node Node to resolve.
     * @return mixed
     */
    public function resolve(Ast\Type\IntersectionTypeNode $node): mixed
    {
        return Type::intersection(
            ...array_map(
                $this->from(...),
                $node->types,
            ),
        );
    }
}
