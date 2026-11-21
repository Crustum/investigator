<?php
declare(strict_types=1);

namespace Crustum\Investigator\DocBlockResolver\Type;

use Crustum\Investigator\DocBlockResolver\AbstractResolver;
use Crustum\Investigator\Type\ClassType;
use Crustum\Investigator\Type\Type;
use PHPStan\PhpDocParser\Ast;

/**
 * Resolves this type doc block nodes to types.
 */
class ThisTypeNode extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PHPStan\PhpDocParser\Ast\Type\ThisTypeNode $node Node to resolve.
     * @return mixed
     */
    public function resolve(Ast\Type\ThisTypeNode $node): mixed
    {
        $receiverType = $this->scope->getReceiverType();

        if ($receiverType instanceof ClassType) {
            return $receiverType;
        }

        return Type::from($this->scope->entityName());
    }
}
