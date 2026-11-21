<?php
declare(strict_types=1);

namespace Crustum\Investigator\DocBlockResolver\PhpDoc;

use Crustum\Investigator\DocBlockResolver\AbstractResolver;
use PHPStan\PhpDocParser\Ast;

/**
 * Resolves assert tag value doc block nodes to types.
 */
class AssertTagValueNode extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PHPStan\PhpDocParser\Ast\PhpDoc\AssertTagValueNode $node Node to resolve.
     * @return mixed
     */
    public function resolve(Ast\PhpDoc\AssertTagValueNode $node): mixed
    {
        return null;
    }
}
