<?php
declare(strict_types=1);

namespace Crustum\Investigator\DocBlockResolver\Type;

use Crustum\Investigator\DocBlockResolver\AbstractResolver;
use PHPStan\PhpDocParser\Ast;

/**
 * Resolves object shape item doc block nodes to types.
 */
class ObjectShapeItemNode extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PHPStan\PhpDocParser\Ast\Type\ObjectShapeItemNode $node Node to resolve.
     * @return mixed
     */
    public function resolve(Ast\Type\ObjectShapeItemNode $node): mixed
    {
        return null;
    }
}
