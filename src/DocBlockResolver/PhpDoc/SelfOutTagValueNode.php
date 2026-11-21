<?php
declare(strict_types=1);

namespace Crustum\Investigator\DocBlockResolver\PhpDoc;

use Crustum\Investigator\DocBlockResolver\AbstractResolver;
use PHPStan\PhpDocParser\Ast;

/**
 * Resolves self out tag value doc block nodes to types.
 */
class SelfOutTagValueNode extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PHPStan\PhpDocParser\Ast\PhpDoc\SelfOutTagValueNode $node Node to resolve.
     * @return mixed
     */
    public function resolve(Ast\PhpDoc\SelfOutTagValueNode $node): mixed
    {
        return $this->from($node->type);
    }
}
