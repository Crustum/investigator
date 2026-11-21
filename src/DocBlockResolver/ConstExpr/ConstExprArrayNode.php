<?php
declare(strict_types=1);

namespace Crustum\Investigator\DocBlockResolver\ConstExpr;

use Crustum\Investigator\DocBlockResolver\AbstractResolver;
use Crustum\Investigator\Type\Type;
use PHPStan\PhpDocParser\Ast;

/**
 * Resolves const expr array doc block nodes to types.
 */
class ConstExprArrayNode extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PHPStan\PhpDocParser\Ast\ConstExpr\ConstExprArrayNode $node Node to resolve.
     * @return mixed
     */
    public function resolve(Ast\ConstExpr\ConstExprArrayNode $node): mixed
    {
        return Type::array(
            array_map(
                $this->from(...),
                $node->items,
            ),
        );
    }
}
