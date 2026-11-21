<?php
declare(strict_types=1);

namespace Crustum\Investigator\DocBlockResolver\ConstExpr;

use Crustum\Investigator\DocBlockResolver\AbstractResolver;
use Crustum\Investigator\Type\Type;
use PHPStan\PhpDocParser\Ast;

/**
 * Resolves const expr integer doc block nodes to types.
 */
class ConstExprIntegerNode extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * Phpdoc-parser hands back the literal verbatim, so hex, binary, octal and
     * underscore-separated forms arrive as strings PHP will not coerce to int.
     *
     * @param \PHPStan\PhpDocParser\Ast\ConstExpr\ConstExprIntegerNode $node Node to resolve.
     * @return mixed
     */
    public function resolve(Ast\ConstExpr\ConstExprIntegerNode $node): mixed
    {
        return Type::int(intval(str_replace('_', '', $node->value), 0));
    }
}
