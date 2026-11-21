<?php
declare(strict_types=1);

namespace Crustum\Investigator\DocBlockResolver\ConstExpr;

use Crustum\Investigator\DocBlockResolver\AbstractResolver;
use Crustum\Investigator\Type\Type;
use PHPStan\PhpDocParser\Ast;

/**
 * Resolves const fetch doc block nodes to types.
 */
class ConstFetchNode extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PHPStan\PhpDocParser\Ast\ConstExpr\ConstFetchNode $node Node to resolve.
     * @return mixed
     */
    public function resolve(Ast\ConstExpr\ConstFetchNode $node): mixed
    {
        if ($node->className === '') {
            return Type::from($node->name);
        }

        if ($node->name === 'class') {
            return Type::from($node->className);
        }

        if ($node->className === 'self') {
            return $this->scope->getConstant($node->name);
        }

        $className = $this->scope->getUse($node->className);

        return $this->reflector->constantType($node->name, $className);
    }
}
