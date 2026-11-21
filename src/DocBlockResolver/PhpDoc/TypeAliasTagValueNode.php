<?php
declare(strict_types=1);

namespace Crustum\Investigator\DocBlockResolver\PhpDoc;

use Crustum\Investigator\DocBlockResolver\AbstractResolver;
use PHPStan\PhpDocParser\Ast;

/**
 * Resolves type alias tag value doc block nodes to types.
 */
class TypeAliasTagValueNode extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PHPStan\PhpDocParser\Ast\PhpDoc\TypeAliasTagValueNode $node Node to resolve.
     * @return mixed
     */
    public function resolve(Ast\PhpDoc\TypeAliasTagValueNode $node): mixed
    {
        return null;
    }
}
