<?php
declare(strict_types=1);

namespace Crustum\Investigator\DocBlockResolver\ConstExpr;

use Crustum\Investigator\DocBlockResolver\AbstractResolver;
use Crustum\Investigator\Type\Type;
use PHPStan\PhpDocParser\Ast;

/**
 * Resolves const expr string doc block nodes to types.
 */
class ConstExprStringNode extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PHPStan\PhpDocParser\Ast\ConstExpr\ConstExprStringNode $node Node to resolve.
     * @return mixed
     */
    public function resolve(Ast\ConstExpr\ConstExprStringNode $node): mixed
    {
        return Type::string($node->value);
    }
}
