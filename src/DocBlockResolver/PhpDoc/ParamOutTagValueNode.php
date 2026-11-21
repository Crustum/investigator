<?php
declare(strict_types=1);

namespace Crustum\Investigator\DocBlockResolver\PhpDoc;

use Crustum\Investigator\DocBlockResolver\AbstractResolver;
use PHPStan\PhpDocParser\Ast;

/**
 * Resolves param out tag value doc block nodes to types.
 */
class ParamOutTagValueNode extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PHPStan\PhpDocParser\Ast\PhpDoc\ParamOutTagValueNode $node Node to resolve.
     * @return mixed
     */
    public function resolve(Ast\PhpDoc\ParamOutTagValueNode $node): mixed
    {
        return null;
    }
}
