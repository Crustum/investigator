<?php
declare(strict_types=1);

namespace Crustum\Investigator\DocBlockResolver\Type;

use Crustum\Investigator\DocBlockResolver\AbstractResolver;
use Crustum\Investigator\Type\Type;
use PHPStan\PhpDocParser\Ast;

/**
 * Resolves conditional type doc block nodes to types.
 */
class ConditionalTypeNode extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PHPStan\PhpDocParser\Ast\Type\ConditionalTypeNode $node Node to resolve.
     * @return mixed
     */
    public function resolve(Ast\Type\ConditionalTypeNode $node): mixed
    {
        return Type::union($this->from($node->if), $this->from($node->else));
    }
}
