<?php
declare(strict_types=1);

namespace Crustum\Investigator\DocBlockResolver\Type;

use Crustum\Investigator\DocBlockResolver\AbstractResolver;
use PHPStan\PhpDocParser\Ast;

/**
 * Resolves const type doc block nodes to types.
 */
class ConstTypeNode extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PHPStan\PhpDocParser\Ast\Type\ConstTypeNode $node Node to resolve.
     * @return mixed
     */
    public function resolve(Ast\Type\ConstTypeNode $node): mixed
    {
        return $this->from($node->constExpr);
    }
}
