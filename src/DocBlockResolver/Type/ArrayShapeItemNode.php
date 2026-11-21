<?php
declare(strict_types=1);

namespace Crustum\Investigator\DocBlockResolver\Type;

use Crustum\Investigator\DocBlockResolver\AbstractResolver;
use PHPStan\PhpDocParser\Ast;

/**
 * Resolves array shape item doc block nodes to types.
 */
class ArrayShapeItemNode extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PHPStan\PhpDocParser\Ast\Type\ArrayShapeItemNode $node Node to resolve.
     * @return mixed
     */
    public function resolve(Ast\Type\ArrayShapeItemNode $node): mixed
    {
        return null;
    }
}
