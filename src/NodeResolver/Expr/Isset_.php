<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr;

use Crustum\Investigator\Analysis\Condition;
use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\NodeResolver\Shared\ResolvesArraysTrait;
use Crustum\Investigator\Type\Contract\Type as TypeContract;
use Crustum\Investigator\Type\MixedType;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves isset_ nodes to types.
 */
class Isset_ extends AbstractResolver
{
    use ResolvesArraysTrait;

    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\Isset_ $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\Isset_ $node): mixed
    {
        return Type::bool();
    }

    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\Isset_ $node Node to resolve.
     * @return mixed
     */
    public function resolveForCondition(Node\Expr\Isset_ $node): mixed
    {
        return array_values(
            array_filter(
                array_map(
                    fn($var): mixed => $this->resolveVarForCondition($var, $node),
                    $node->vars,
                ),
            ),
        );
    }

    /**
     * Resolve var for condition.
     *
     * @param \PhpParser\Node\Expr $var Var.
     * @param \PhpParser\Node\Expr\Isset_ $node Node to resolve.
     * @return mixed
     */
    public function resolveVarForCondition(Node\Expr $var, Node\Expr\Isset_ $node): mixed
    {
        if ($this->scope->state()->canHandle($var)) {
            return Condition::from(
                $var,
                $this->scope->state()->getAtLine($var)?->type() ?? Type::mixed(),
            )
                ->whenTrue(fn($_, TypeContract $type): TypeContract => $type->nullable(false))
                ->whenFalse(fn($_, TypeContract $type): TypeContract => $type->nullable(true));
        }

        if ($var instanceof Node\Expr\ArrayDimFetch) {
            $key = $this->fromOutsideOfCondition($var->dim);

            if ($key instanceof MixedType || ! property_exists($key, 'value') || $key->value === null) {
                return null;
            }

            [$varToLookFor, $keys] = $this->resolveArrayVarAndKeys($var);

            return Condition::from(
                $var,
                $this->scope->state()->getAtLine($varToLookFor)?->type() ?? Type::mixed(),
            )
                ->whenTrue(fn($_, TypeContract $type): TypeContract => $type->nullable(false))
                ->whenFalse(fn() => $this->scope->state()->removeArrayKeyType($varToLookFor, $keys, Type::null(), $node));
        }

        return null;
    }
}
