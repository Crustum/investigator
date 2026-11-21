<?php
declare(strict_types=1);

namespace Crustum\Investigator\DocBlockResolver\PhpDoc;

use Crustum\Investigator\DocBlockResolver\AbstractResolver;
use PHPStan\PhpDocParser\Ast;
use PHPStan\PhpDocParser\Ast\Type\TypeNode;

/**
 * Resolves method tag value doc block nodes to types.
 */
class MethodTagValueNode extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PHPStan\PhpDocParser\Ast\PhpDoc\MethodTagValueNode $node Node to resolve.
     * @return mixed
     */
    public function resolve(Ast\PhpDoc\MethodTagValueNode $node): mixed
    {
        $scope = $this->scope->newChildScope();

        $scope->setMethodName($node->methodName);

        if ($node->returnType instanceof TypeNode) {
            $returnTypes = $this->from($node->returnType);

            if ($returnTypes) {
                $scope->addReturnType($returnTypes, -1);
            }
        }

        return null;
    }
}
