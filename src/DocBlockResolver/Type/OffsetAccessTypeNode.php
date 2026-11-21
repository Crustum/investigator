<?php
declare(strict_types=1);

namespace Crustum\Investigator\DocBlockResolver\Type;

use Crustum\Investigator\DocBlockResolver\AbstractResolver;
use PHPStan\PhpDocParser\Ast;

/**
 * Resolves offset access type doc block nodes to types.
 */
class OffsetAccessTypeNode extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PHPStan\PhpDocParser\Ast\Type\OffsetAccessTypeNode $node Node to resolve.
     * @return mixed
     */
    public function resolve(Ast\Type\OffsetAccessTypeNode $node): mixed
    {
        return null;
    }
}
