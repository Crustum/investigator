<?php
declare(strict_types=1);

namespace Crustum\Investigator\DocBlockResolver\Type;

use Crustum\Investigator\DocBlockResolver\AbstractResolver;
use PHPStan\PhpDocParser\Ast;

/**
 * Resolves invalid type doc block nodes to types.
 */
class InvalidTypeNode extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PHPStan\PhpDocParser\Ast\Type\InvalidTypeNode $node Node to resolve.
     * @return mixed
     */
    public function resolve(Ast\Type\InvalidTypeNode $node): mixed
    {
        return null;
    }
}
