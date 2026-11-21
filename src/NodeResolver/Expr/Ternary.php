<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr;

use Crustum\Investigator\Analysis\Condition;
use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Type\Contract\Type as TypeContract;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;
use PhpParser\Node\Expr;

/**
 * Resolves ternary nodes to types.
 */
class Ternary extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\Ternary $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\Ternary $node): mixed
    {
        if (!$node->if instanceof Expr) {
            return $this->from($node->else);
        }

        $this->scope->startConditionAnalysis();
        $result = $this->from($node->cond);
        $this->scope->endConditionAnalysis();

        if (! $result instanceof Condition) {
            return Type::union($this->from($node->if), $this->from($node->else));
        }

        if (! $result->hasConditions()) {
            $result->whenTrue(fn($_, TypeContract $type): TypeContract => $type->nullable(false));
        }

        $ifCondition = clone $result;
        $ifCondition->type = clone $result->type;

        $elseCondition = clone $result;
        $elseCondition->type = clone $result->type;

        $if = $ifCondition->apply();
        $else = $elseCondition->toggle()->apply();

        if ($this->scope->state()->canHandle($node->if)) {
            $this->scope->state()->add($node->if, $if);
        }

        $ifType = $this->from($node->if);

        if ($this->scope->state()->canHandle($node->else)) {
            $this->scope->state()->add($node->else, $else);
        }

        $elseType = $this->from($node->else);

        return Type::union($ifType, $elseType);
    }

    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\Ternary $node Node to resolve.
     * @return mixed
     */
    public function resolveForCondition(Node\Expr\Ternary $node): mixed
    {
        return $this->resolve($node);
    }
}
