<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr;

use Crustum\Investigator\Analysis\Condition;
use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Type\ArrayType;
use Crustum\Investigator\Type\BoolType;
use Crustum\Investigator\Type\CallableType;
use Crustum\Investigator\Type\Contract\Type as TypeContract;
use Crustum\Investigator\Type\Entity\InertiaRender;
use Crustum\Investigator\Type\Entity\View;
use Crustum\Investigator\Type\IntType;
use Crustum\Investigator\Type\NullType;
use Crustum\Investigator\Type\NumberType;
use Crustum\Investigator\Type\StringType;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves func call nodes to types.
 */
class FuncCall extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\FuncCall $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\FuncCall $node): mixed
    {
        $returnTypes = [];

        if ($this->scope->state()->canHandle($node->name)) {
            $type = $this->scope->state()->getAtLine($node->name)?->type();

            if (!$type instanceof TypeContract || ! $type instanceof CallableType) {
                return Type::mixed();
            }

            return $type->returnType;
        }

        if ($node->name instanceof Node\Expr\ArrayDimFetch) {
            return $this->from($node->name);
        }

        if (! $node->name instanceof Node\Name) {
            return Type::mixed();
        }

        $name = $node->name->toString();

        $returnTypes = array_merge(
            $this->reflector->functionReturnType($name, $node),
            $this->handleEntities($name, $node),
        );

        return Type::union(...$returnTypes);
    }

    /**
     * Handle entities.
     *
     * @param string $name Name to resolve.
     * @param \PhpParser\Node\Expr\FuncCall $node Node to resolve.
     * @return list<mixed>
     */
    protected function handleEntities(string $name, Node\Expr\FuncCall $node): array
    {
        return match ($name) {
            'view' => $this->handleViewEntity($node),
            'inertia' => $this->handleInertiaEntity($node),
            default => [],
        };
    }

    /**
     * Handle view entity.
     *
     * @param \PhpParser\Node\Expr\FuncCall $node Node to resolve.
     * @return list<mixed>
     */
    protected function handleViewEntity(Node\Expr\FuncCall $node): array
    {
        $args = array_map(fn($arg): mixed => $this->from($arg->value), $node->getArgs());

        if (count($args) === 0) {
            return [];
        }

        return [
            new View(
                $args[0]->value,
                $args[1] ?? Type::arrayShape(Type::string(), Type::mixed()),
            ),
        ];
    }

    /**
     * Handle inertia entity.
     *
     * @param \PhpParser\Node\Expr\FuncCall $node Node to resolve.
     * @return list<mixed>
     */
    protected function handleInertiaEntity(Node\Expr\FuncCall $node): array
    {
        $args = array_map(fn($arg): mixed => $this->from($arg->value), $node->getArgs());

        if (count($args) === 0) {
            return [];
        }

        $propsArg = $node->getArgs()[1] ?? null;

        if ($propsArg instanceof Node\Arg) {
            $args[1] = $this->reflector->preferReturnedLiteral($propsArg->value, $args[1] ?? null);
        }

        return [
            new InertiaRender(
                $args[0]->value,
                $args[1] ?? Type::arrayShape(Type::string(), Type::mixed()),
            ),
        ];
    }

    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\FuncCall $node Node to resolve.
     * @return mixed
     */
    public function resolveForCondition(Node\Expr\FuncCall $node): mixed
    {
        if (! $node->name instanceof Node\Name) {
            return Type::mixed();
        }

        $type = match ($node->name->toString()) {
            'is_array' => new ArrayType([]),
            'is_bool' => new BoolType(),
            'is_int' => new IntType(),
            'is_integer' => new IntType(),
            'is_null' => new NullType(),
            'is_numeric' => new NumberType(),
            'is_string' => new StringType(),
            'is_callable' => new CallableType([]),
            default => null,
        };

        if ($type === null) {
            return null;
        }

        $firstArg = $node->args[0] ?? null;

        if (! $firstArg instanceof Node\Arg) {
            return null;
        }

        $arg = $firstArg->value;

        if ($this->scope->state()->canHandle($arg)) {
            return Condition::from(
                $arg,
                $this->scope->state()->getAtLine($arg)?->type() ?? Type::mixed(),
            )
                ->whenTrue(fn(Condition $c): Condition => $c->setType($type))
                ->whenFalse(fn(Condition $c): Condition => $c->removeType($type))
                ->makeTrue();
        }

        if ($arg instanceof Node\Expr\Assign) {
            return $this->from($arg);
        }

        return null;
    }
}
