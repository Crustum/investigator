<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr;

use Cake\Validation\Validator;
use Cake\View\View as CakeView;
use Crustum\InertiaCakephp\Inertia as InertiaEntry;
use Crustum\Investigator\Analysis\Condition;
use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\NodeResolver\Shared\AddsValidationRulesTrait;
use Crustum\Investigator\NodeResolver\Shared\ResolvesClosureReturnTypesTrait;
use Crustum\Investigator\Support\Util;
use Crustum\Investigator\Trait\LazilyLoadsDependenciesTrait;
use Crustum\Investigator\Type\ClassType;
use Crustum\Investigator\Type\Contract\MultiType;
use Crustum\Investigator\Type\Contract\Type as TypeContract;
use Crustum\Investigator\Type\Entity\InertiaRender;
use Crustum\Investigator\Type\Entity\View;
use Crustum\Investigator\Type\StringType;
use Crustum\Investigator\Type\TemplateTagType;
use Crustum\Investigator\Type\Type;
use Crustum\Investigator\Type\UnionType;
use PhpParser\Node;
use Throwable;

/**
 * Resolves static call nodes to types.
 */
class StaticCall extends AbstractResolver
{
    use AddsValidationRulesTrait;
    use LazilyLoadsDependenciesTrait;
    use ResolvesClosureReturnTypesTrait;

    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\StaticCall $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\StaticCall $node): mixed
    {
        $class = $this->from($node->class);
        $method = $node->name instanceof Node\Identifier ? $node->name->name : $this->from($node->name);

        if ($method === 'macro') {
            if (Type::is($class, ClassType::class)) {
                $this->handleMacro($class, $node);
            }
        }

        $ruleArg = $node->args[1] ?? null;

        if ($class instanceof ClassType && $class->value === Validator::class && $method === 'make' && $ruleArg instanceof Node\Arg) {
            $this->addValidationRules($ruleArg->value);
        }

        if ($class instanceof UnionType) {
            $class = $this->resolveUnion($class);
        }

        if ($class instanceof StringType) {
            return $class->value === null ? null : Type::mixed();
        }

        if ($method instanceof MultiType) {
            $returnTypes = [];

            foreach ($method->getTypes() as $type) {
                $methodName = Type::stringValue($type);

                if ($methodName === null) {
                    continue;
                }

                $returnTypes = array_merge(
                    $returnTypes,
                    $this->reflector->methodReturnType($class, $methodName, $node),
                );
            }

            return Type::union(...$returnTypes);
        }

        if ($class instanceof Condition) {
            $class = $class->type;
        }

        $entityReturnTypes = $this->handleEntities($class, $method, $node);

        if ($class instanceof ClassType && $this->entitiesFullyDescribeReturnType($class, $method, $entityReturnTypes)) {
            return Type::union(...$entityReturnTypes);
        }

        $returnTypes = array_merge(
            $entityReturnTypes,
            $this->reflector->methodReturnType($class, $method, $node),
        );

        return Type::union(...$returnTypes);
    }

    /**
     * Handle macro.
     *
     * @param \Crustum\Investigator\Type\ClassType $class Class name or type.
     * @param \PhpParser\Node\Expr\StaticCall $node Node to resolve.
     * @return void
     */
    protected function handleMacro(ClassType $class, Node\Expr\StaticCall $node): void
    {
        $nameArg = $node->args[0] ?? null;
        $callbackArg = $node->args[1] ?? null;

        if (! $nameArg instanceof Node\Arg || ! $callbackArg instanceof Node\Arg) {
            return;
        }

        $macroName = $this->from($nameArg->value);
        $macroResolution = $this->from($callbackArg->value);

        if (Type::is($macroName, StringType::class) && $macroName->value !== null) {
            $this->scope->addMacro($class->value, $macroName->value, $macroResolution);
        }
    }

    /**
     * Handle entities.
     *
     * @param \Crustum\Investigator\Type\ClassType $class Class name or type.
     * @param string $method Method name.
     * @param \PhpParser\Node\Expr\StaticCall $node Node to resolve.
     * @return list<mixed>
     */
    protected function handleEntities(ClassType $class, string $method, Node\Expr\StaticCall $node): array
    {
        return match ($class->value) {
            InertiaEntry::class => $this->handleInertiaEntity($method, $node),
            CakeView::class => $this->handleViewEntity($method, $node),
            default => $this->handleEntitiesFallback($class, $method, $node),
        };
    }

    /**
     * Handle entities fallback.
     *
     * @param \Crustum\Investigator\Type\ClassType $class Class name or type.
     * @param string $method Method name.
     * @param \PhpParser\Node\Expr\StaticCall $node Node to resolve.
     * @return list<mixed>
     */
    protected function handleEntitiesFallback(ClassType $class, string $method, Node\Expr\StaticCall $node): array
    {
        if (in_array($method, ['collection', 'make'], true)) {
            return $this->handlePossibleResourceStaticCall($class, isCollection: $method === 'collection');
        }

        return [];
    }

    /**
     * Entities fully describe return type.
     *
     * @param \Crustum\Investigator\Type\ClassType $class Class name or type.
     * @param string $method Method name.
     * @param list<mixed> $entityReturnTypes Entity return types.
     * @return bool
     */
    protected function entitiesFullyDescribeReturnType(ClassType $class, string $method, array $entityReturnTypes): bool
    {
        if (count($entityReturnTypes) === 0) {
            return false;
        }

        if (
            $class->value === InertiaEntry::class
            && in_array($method, ['defer', 'optional', 'lazy', 'always', 'merge', 'scroll'], true)
        ) {
            return true;
        }

        if (! in_array($method, ['collection', 'make'], true)) {
            return false;
        }

        $resolved = $class->resolved();

        return class_exists($resolved) && Util::isCakeResource($resolved);
    }

    /**
     * Handle possible resource static call.
     *
     * @param \Crustum\Investigator\Type\ClassType $class Class name or type.
     * @param bool $isCollection Is collection.
     * @return list<mixed>
     */
    protected function handlePossibleResourceStaticCall(ClassType $class, bool $isCollection): array
    {
        $resolved = $class->resolved();

        if (! class_exists($resolved) || ! Util::isCakeResource($resolved)) {
            return [];
        }

        try {
            $resourceResponse = $this->getResourceAnalyzer()->buildResourceResponse($resolved, isCollection: $isCollection);

            if ($resourceResponse) {
                return [$resourceResponse];
            }
        } catch (Throwable) {
        }

        return [];
    }

    /**
     * Handle inertia entity.
     *
     * @param string $method Method name.
     * @param \PhpParser\Node\Expr\StaticCall $node Node to resolve.
     * @return list<mixed>
     */
    protected function handleInertiaEntity(string $method, Node\Expr\StaticCall $node): array
    {
        if ($method === 'render') {
            $args = array_map(fn($arg): mixed => $this->from($arg->value), $node->getArgs());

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

        if (in_array($method, ['defer', 'optional', 'lazy', 'always', 'merge', 'scroll'], true)) {
            $args = $node->getArgs();

            if ($args === []) {
                return [Type::mixed()];
            }

            $firstArg = $args[0] ?? null;

            if (! $firstArg instanceof Node\Arg) {
                return [Type::mixed()];
            }

            $type = $this->resolveClosureReturnType($firstArg->value)
                ?? ($method === 'scroll' ? $this->from($firstArg->value) : Type::mixed());

            if (in_array($method, ['defer', 'optional', 'lazy'], true) && $type instanceof TypeContract) {
                $type = (clone $type)->optional();
            }

            return [$type];
        }

        return [];
    }

    /**
     * Handle view entity.
     *
     * @param string $method Method name.
     * @param \PhpParser\Node\Expr\StaticCall $node Node to resolve.
     * @return list<mixed>
     */
    protected function handleViewEntity(string $method, Node\Expr\StaticCall $node): array
    {
        if ($method !== 'render') {
            return [];
        }

        $args = array_map(fn($arg): mixed => $this->from($arg->value), $node->getArgs());

        return [
            new View(
                $args[0]->value,
                $args[1] ?? Type::arrayShape(Type::string(), Type::mixed()),
            ),
        ];
    }

    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\StaticCall $node Node to resolve.
     * @return mixed
     */
    public function resolveForCondition(Node\Expr\StaticCall $node): mixed
    {
        return $this->resolve($node);
    }

    /**
     * Resolve union.
     *
     * @param \Crustum\Investigator\Type\UnionType $union Union.
     * @return mixed
     */
    protected function resolveUnion(UnionType $union): mixed
    {
        foreach ($union->types as $type) {
            if ($type instanceof ClassType) {
                return $type;
            }

            if ($type instanceof StringType) {
                if ($type->value !== null && Util::isClassOrInterface($type->value)) {
                    return new ClassType($type->value);
                }

                if ($type->value !== null) {
                    $templateTag = $this->scope->getTemplateTag($type->value);

                    if ($templateTag instanceof TemplateTagType) {
                        return $templateTag->bound;
                    }
                }
            }
        }

        return null;
    }
}
