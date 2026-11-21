<?php
declare(strict_types=1);

namespace Crustum\Investigator\DocBlockResolver\PhpDoc;

use Crustum\Investigator\DocBlockResolver\AbstractResolver;
use PHPStan\PhpDocParser\Ast;

/**
 * Resolves method tag value parameter doc block nodes to types.
 */
class MethodTagValueParameterNode extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PHPStan\PhpDocParser\Ast\PhpDoc\MethodTagValueParameterNode $node Node to resolve.
     * @return mixed
     */
    public function resolve(Ast\PhpDoc\MethodTagValueParameterNode $node): mixed
    {
        return null;
    }
}
