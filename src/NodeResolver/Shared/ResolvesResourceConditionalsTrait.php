<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Shared;

use Crustum\Investigator\Support\Util;
use Crustum\Investigator\Type\ArrayType;
use Crustum\Investigator\Type\ClassType;
use Crustum\Investigator\Type\Contract\Type as TypeContract;
use Crustum\Investigator\Type\StringType;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;
use PhpParser\Node\Expr;
use Throwable;

/**
 * Resolves resource conditional method calls (`when`, `mergeWhen`, ...) to types.
 */
trait ResolvesResourceConditionalsTrait
{
    use ResolvesClosureReturnTypesTrait;

    /**
     * Conditional method names handled as resource conditionals.
     *
     * @var list<string>
     */
    protected static array $conditionalMethods = [
        'when',
        'whenHas',
        'whenNotNull',
        'whenLoaded',
        'whenCounted',
        'whenAggregated',
        'whenPivotLoaded',
        'whenPivotLoadedAs',
        'mergeWhen',
    ];

    /**
     * Whether a receiver type is a CakePHP API resource.
     *
     * The Cake resource model is defined with the P5 resource analyzer;
     * until then no class counts as a resource and conditional branches
     * resolve through the generic method path.
     *
     * @param \Crustum\Investigator\Type\ClassType $var Receiver type.
     * @return bool
     */
    protected function isJsonResource(ClassType $var): bool
    {
        try {
            $className = $this->scope->getUse($var->value);

            return class_exists($className) && Util::isCakeResource($className);
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Resolve resource conditional.
     *
     * @param \Crustum\Investigator\Type\ClassType $var Var.
     * @param string $method Method name.
     * @param \PhpParser\Node\Expr\MethodCall|\PhpParser\Node\Expr\NullsafeMethodCall $node Node to resolve.
     * @return \Crustum\Investigator\Type\Contract\Type
     */
    protected function resolveResourceConditional(ClassType $var, string $method, Node\Expr\MethodCall|Node\Expr\NullsafeMethodCall $node): TypeContract
    {
        $args = $node->getArgs();

        $type = match ($method) {
            'when' => $this->resolveWhen($args),
            'whenHas' => $this->resolveWhenHas($args),
            'whenNotNull' => $this->resolveWhenNotNull($args),
            'whenLoaded' => $this->resolveWhenLoaded($args),
            'whenCounted' => Type::int(),
            'whenAggregated' => Type::mixed(),
            'whenPivotLoaded', 'whenPivotLoadedAs' => $this->resolveWhenPivotLoaded($args),
            'mergeWhen' => $this->resolveMergeWhen($args),
            default => Type::mixed(),
        };

        return (clone $type)->optional();
    }

    /**
     * when($condition, $value, $default = null)
     * The value can be a literal or a closure.
     *
     * @param array<int, \PhpParser\Node\Arg|\PhpParser\Node\VariadicPlaceholder> $args Call arguments.
     * @return \Crustum\Investigator\Type\Contract\Type
     */
    protected function resolveWhen(array $args): TypeContract
    {
        if (! isset($args[1])) {
            return Type::mixed();
        }

        $valueExpr = $args[1] instanceof Node\Arg ? $args[1]->value : null;

        if (!$valueExpr instanceof Expr) {
            return Type::mixed();
        }

        return $this->resolveClosureReturnType($valueExpr) ?? $this->from($valueExpr) ?? Type::mixed();
    }

    /**
     * whenHas($attribute)
     * Returns the model attribute value if present.
     *
     * @param array<int, \PhpParser\Node\Arg|\PhpParser\Node\VariadicPlaceholder> $args Call arguments.
     * @return \Crustum\Investigator\Type\Contract\Type
     */
    protected function resolveWhenHas(array $args): TypeContract
    {
        if (! isset($args[0])) {
            return Type::mixed();
        }

        $attrName = $args[0] instanceof Node\Arg ? $this->from($args[0]->value) : null;

        if ($attrName instanceof StringType && $attrName->value !== null) {
            $property = $this->scope->state()->properties()->get($attrName->value);

            if ($property) {
                return $property;
            }
        }

        return Type::mixed();
    }

    /**
     * whenNotNull($value)
     *
     * @param array<int, \PhpParser\Node\Arg|\PhpParser\Node\VariadicPlaceholder> $args Call arguments.
     * @return \Crustum\Investigator\Type\Contract\Type
     */
    protected function resolveWhenNotNull(array $args): TypeContract
    {
        if (! isset($args[0]) || ! $args[0] instanceof Node\Arg) {
            return Type::mixed();
        }

        return $this->from($args[0]->value) ?? Type::mixed();
    }

    /**
     * whenLoaded($relation)
     * Returns the relation value if eager-loaded.
     *
     * @param array<int, \PhpParser\Node\Arg|\PhpParser\Node\VariadicPlaceholder> $args Call arguments.
     * @return \Crustum\Investigator\Type\Contract\Type
     */
    protected function resolveWhenLoaded(array $args): TypeContract
    {
        if (! isset($args[0]) || ! $args[0] instanceof Node\Arg) {
            return Type::mixed();
        }

        if (isset($args[1]) && $args[1] instanceof Node\Arg) {
            $closureType = $this->resolveClosureReturnType($args[1]->value);

            if ($closureType !== null) {
                return $closureType;
            }

            return $this->from($args[1]->value) ?? Type::mixed();
        }

        $relationName = $this->from($args[0]->value);

        if ($relationName instanceof StringType && $relationName->value !== null) {
            $property = $this->scope->state()->properties()->get($relationName->value);

            if ($property) {
                return $property;
            }
        }

        return Type::mixed();
    }

    /**
     * whenPivotLoaded($table, $value) / whenPivotLoadedAs($accessor, $table, $value)
     *
     * @param array<int, \PhpParser\Node\Arg|\PhpParser\Node\VariadicPlaceholder> $args Call arguments.
     * @return \Crustum\Investigator\Type\Contract\Type
     */
    protected function resolveWhenPivotLoaded(array $args): TypeContract
    {
        $valueArg = end($args);

        if (! $valueArg instanceof Node\Arg) {
            return Type::mixed();
        }

        return $this->resolveClosureReturnType($valueArg->value) ?? $this->from($valueArg->value) ?? Type::mixed();
    }

    /**
     * mergeWhen($condition, $array)
     * Each key in $array becomes optional in the parent.
     *
     * @param array<int, \PhpParser\Node\Arg|\PhpParser\Node\VariadicPlaceholder> $args Call arguments.
     * @return \Crustum\Investigator\Type\Contract\Type
     */
    protected function resolveMergeWhen(array $args): TypeContract
    {
        if (! isset($args[1]) || ! $args[1] instanceof Node\Arg) {
            return Type::mixed();
        }

        $valueExpr = $args[1]->value;

        $closureType = $this->resolveClosureReturnType($valueExpr);

        if ($closureType !== null) {
            return $closureType;
        }

        $resolved = $this->from($valueExpr);

        if (! $resolved instanceof ArrayType) {
            return $resolved ?? Type::mixed();
        }

        $optionalValues = [];

        foreach ($resolved->value as $key => $value) {
            if ($value instanceof TypeContract) {
                $optionalValues[$key] = (clone $value)->optional();
            } else {
                $optionalValues[$key] = $value;
            }
        }

        return new ArrayType($optionalValues);
    }
}
