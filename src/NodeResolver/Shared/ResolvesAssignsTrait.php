<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Shared;

use Crustum\Investigator\Result\VariableState;
use Crustum\Investigator\Type\ArrayShapeType;
use Crustum\Investigator\Type\ArrayType;
use Crustum\Investigator\Type\IntType;
use Crustum\Investigator\Type\StringType;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;
use PhpParser\Node\Expr;

/**
 * Resolves assignment expressions, tracking assigned values in scope state.
 */
trait ResolvesAssignsTrait
{
    use ResolvesArraysTrait;

    /**
     * Resolve assign.
     *
     * @param \PhpParser\Node\Expr\Assign|\PhpParser\Node\Expr\AssignRef $node Node to resolve.
     * @return mixed
     */
    protected function resolveAssign(Node\Expr\Assign|Node\Expr\AssignRef $node): mixed
    {
        $result = $this->getResult($node);

        if ($this->scope->analyzingConditionPaused()) {
            if ($result instanceof VariableState) {
                $result->markNonTerminable();
            }
        }

        return $result;
    }

    /**
     * Get result.
     *
     * @param \PhpParser\Node\Expr\Assign|\PhpParser\Node\Expr\AssignRef $node Node to resolve.
     * @return mixed
     */
    protected function getResult(Node\Expr\Assign|Node\Expr\AssignRef $node): mixed
    {
        $pendingDocBlock = $this->scope->getPendingDocBlock();

        if ($pendingDocBlock !== null) {
            $result = $this->docBlockParser->parseVar($pendingDocBlock->getText());

            if ($result !== null) {
                return $this->scope->state()->add($node->var, $result);
            }
        }

        if ($node->var instanceof Node\Expr\ArrayDimFetch) {
            return $this->resolveForDimFetch($node);
        }

        if ($node->var instanceof Node\Expr\Variable && $node->var->name instanceof Node\Expr\Variable) {
            return null;
        }

        if ($node->var instanceof Node\Expr\List_) {
            $result = [];
            $expr = $this->from($node->expr);

            $values = match (true) {
                $expr instanceof ArrayType => $expr->value,
                $expr instanceof ArrayShapeType => array_fill(0, count($node->var->items), $expr->valueType),
                default => [],
            };

            foreach ($node->var->items as $index => $item) {
                if ($item === null) {
                    continue;
                }

                if ($item->value instanceof Node\Expr\ArrayDimFetch) {
                    $dim = $item->value->dim instanceof Expr ? $this->from($item->value->dim) : Type::int();
                    $validDim = Type::is($dim, StringType::class, IntType::class) && $dim->value !== null;

                    if ($validDim) {
                        [$varToLookFor, $keys] = $this->resolveArrayVarAndKeys($item->value);

                        $this->scope->state()->updateArrayKey(
                            $varToLookFor,
                            $keys,
                            $values[$index] ?? Type::mixed(),
                            $node,
                        );
                        $result[] = null;
                    }
                } else {
                    $result[] = $this->scope->state()->add($item->value, $values[$index] ?? Type::mixed());
                }
            }

            return $result;
        }

        $result = $this->from($node->expr);

        if ($result === null) {
            return Type::mixed();
        }

        if ($result instanceof VariableState) {
            $result = $result->type();
        }

        return $this->scope->state()->add($node->var, $result);
    }

    /**
     * Resolve for dim fetch.
     *
     * @param \PhpParser\Node\Expr\Assign|\PhpParser\Node\Expr\AssignRef $node Node to resolve.
     * @return mixed
     */
    protected function resolveForDimFetch(Node\Expr\Assign|Node\Expr\AssignRef $node): mixed
    {
        /** @var \PhpParser\Node\Expr\ArrayDimFetch $dimFetch */
        $dimFetch = $node->var;

        $dim = $dimFetch->dim === null ? Type::int() : $this->from($dimFetch->dim);
        $validDim = Type::is($dim, StringType::class, IntType::class) && $dim->value !== null;
        $result = $this->from($node->expr);

        if ($validDim) {
            [$varToLookFor, $keys] = $this->resolveArrayVarAndKeys($dimFetch);

            $this->scope->state()->updateArrayKey(
                $varToLookFor,
                $keys,
                $result,
                $node,
            );
        }

        return $result;
    }
}
