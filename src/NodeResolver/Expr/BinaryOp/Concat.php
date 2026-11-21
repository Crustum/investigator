<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr\BinaryOp;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Type\StringType;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves concat nodes to types.
 */
class Concat extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\BinaryOp\Concat $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\BinaryOp\Concat $node): mixed
    {
        $left = $this->from($node->left) ?? Type::string();
        $right = $this->from($node->right) ?? Type::string();

        if (Type::is($left, StringType::class) && Type::is($right, StringType::class)) {
            return Type::string($left->value . $right->value);
        }

        return Type::string();
    }
}
