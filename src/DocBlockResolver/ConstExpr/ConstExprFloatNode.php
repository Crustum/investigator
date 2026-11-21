<?php
declare(strict_types=1);

namespace Crustum\Investigator\DocBlockResolver\ConstExpr;

use Crustum\Investigator\DocBlockResolver\AbstractResolver;
use Crustum\Investigator\Type\Type;
use PHPStan\PhpDocParser\Ast;

/**
 * Resolves const expr float doc block nodes to types.
 */
class ConstExprFloatNode extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PHPStan\PhpDocParser\Ast\ConstExpr\ConstExprFloatNode $node Node to resolve.
     * @return mixed
     */
    public function resolve(Ast\ConstExpr\ConstExprFloatNode $node): mixed
    {
        return Type::float((float)str_replace('_', '', $node->value));
    }
}
