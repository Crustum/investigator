<?php
declare(strict_types=1);

namespace Crustum\Investigator\DocBlockResolver\PhpDoc;

use Crustum\Investigator\DocBlockResolver\AbstractResolver;
use PHPStan\PhpDocParser\Ast;

/**
 * Resolves param immediately invoked callable tag value doc block nodes to types.
 */
class ParamImmediatelyInvokedCallableTagValueNode extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PHPStan\PhpDocParser\Ast\PhpDoc\ParamImmediatelyInvokedCallableTagValueNode $node Node to resolve.
     * @return mixed
     */
    public function resolve(Ast\PhpDoc\ParamImmediatelyInvokedCallableTagValueNode $node): mixed
    {
        return null;
    }
}
