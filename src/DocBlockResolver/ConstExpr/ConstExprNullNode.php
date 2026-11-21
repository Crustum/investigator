<?php
declare(strict_types=1);

namespace Crustum\Investigator\DocBlockResolver\ConstExpr;

use Crustum\Investigator\DocBlockResolver\AbstractResolver;
use Crustum\Investigator\Type\Type;
use PHPStan\PhpDocParser\Ast;

/**
 * Resolves const expr null doc block nodes to types.
 */
class ConstExprNullNode extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PHPStan\PhpDocParser\Ast\ConstExpr\ConstExprNullNode $node Node to resolve.
     * @return mixed
     */
    public function resolve(Ast\ConstExpr\ConstExprNullNode $node): mixed
    {
        return Type::null();
    }
}
