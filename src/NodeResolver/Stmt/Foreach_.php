<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Stmt;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Type\ArrayShapeType;
use Crustum\Investigator\Type\ArrayType;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;
use PhpParser\Node\Expr;

/**
 * Resolves foreach_ nodes to types.
 */
class Foreach_ extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Stmt\Foreach_ $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Stmt\Foreach_ $node): mixed
    {
        $iterating = $this->from($node->expr);

        if ($node->keyVar instanceof Expr) {
            $this->scope->state()->add(
                $node->keyVar,
                match (true) {
                    $iterating instanceof ArrayType => $iterating->keyType(),
                    $iterating instanceof ArrayShapeType => $iterating->keyType,
                    default => Type::mixed(),
                },
            );
        }

        if ($node->valueVar instanceof Node\Expr\List_) {
            foreach ($node->valueVar->items as $item) {
                $this->scope->state()->add($item->value, $this->from($item->value));
            }
        } else {
            $this->scope->state()->add(
                $node->valueVar,
                match (true) {
                    $iterating instanceof ArrayType => $iterating->valueType(),
                    $iterating instanceof ArrayShapeType => $iterating->valueType,
                    default => Type::mixed(),
                },
            );
        }

        return null;
    }
}
