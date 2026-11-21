<?php
declare(strict_types=1);

namespace Crustum\Investigator\DocBlockResolver\PhpDoc;

use Crustum\Investigator\DocBlockResolver\AbstractResolver;
use PHPStan\PhpDocParser\Ast;

/**
 * Resolves assert tag method value doc block nodes to types.
 */
class AssertTagMethodValueNode extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PHPStan\PhpDocParser\Ast\PhpDoc\AssertTagMethodValueNode $node Node to resolve.
     * @return mixed
     */
    public function resolve(Ast\PhpDoc\AssertTagMethodValueNode $node): mixed
    {
        return null;
    }
}
