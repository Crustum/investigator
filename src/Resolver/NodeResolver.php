<?php
declare(strict_types=1);

namespace Crustum\Investigator\Resolver;

use Crustum\Investigator\Analysis\Scope;
use Crustum\Investigator\Debug\Debug;
use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Parser\DocBlockParser;
use Crustum\Investigator\Reflector\Reflector;
use Crustum\Investigator\Type\Type;
use PhpParser\NodeAbstract;
use ReflectionMethod;
use RuntimeException;
use Throwable;

/**
 * Resolves parser nodes to types with the current scope.
 */
class NodeResolver
{
    /**
     * @var array<string, mixed>
     */
    protected array $resolved = [];

    /**
     * @var array<string, bool>
     */
    protected array $hasExitBehaviour = [];

    /**
     * @param \Crustum\Investigator\Parser\DocBlockParser $docBlockParser Doc block parser
     * @param \Crustum\Investigator\Reflector\Reflector $reflector Reflector
     */
    public function __construct(
        protected DocBlockParser $docBlockParser,
        protected Reflector $reflector,
    ) {
    }

    /**
     * Resolve a node with a scope, returning the type and the scope to continue with.
     *
     * @param \PhpParser\NodeAbstract $node Node to resolve
     * @param \Crustum\Investigator\Analysis\Scope $scope Current scope
     * @return array{0: mixed, 1: \Crustum\Investigator\Analysis\Scope|null}
     */
    public function fromWithScope(NodeAbstract $node, Scope $scope): array
    {
        $resolver = $this->resolveClassInstance($node);
        $resolver->setScope($scope);

        try {
            if ($scope->isAnalyzingCondition()) {
                $newScope = $scope;
                $resolved = method_exists($resolver, 'resolveForCondition') ? $resolver->resolveForCondition($node) : null;
            } else {
                $newScope = $resolver->scope();
                $resolver->setScope($newScope);
                $resolved = $resolver->resolve($node);
            }
        } catch (Throwable $throwable) {
            Debug::error($throwable, 'Resolving node');

            return Debug::throwOr($throwable, fn(): array => [Type::mixed(), $newScope ?? null]);
        }

        return [$resolved, $newScope];
    }

    /**
     * Handle a node exit, returning the scope to continue with.
     *
     * @param \PhpParser\NodeAbstract $node Node exited
     * @param \Crustum\Investigator\Analysis\Scope $scope Current scope
     * @return \Crustum\Investigator\Analysis\Scope
     */
    public function exitNode(NodeAbstract $node, Scope $scope): Scope
    {
        $className = $this->getClassName($node);

        $this->hasExitBehaviour[$className] ??= $this->resolverHasExitBehaviour($className);

        if (!$this->hasExitBehaviour[$className]) {
            return $scope;
        }

        $resolver = $this->resolveClassInstance($node);

        $resolver->setScope($scope);
        $resolver->onExit($node);

        return $resolver->exitScope();
    }

    /**
     * Whether resolving a node class has exit behaviour beyond handing the scope back.
     *
     * @param string $className Resolver class name
     * @return bool
     */
    protected function resolverHasExitBehaviour(string $className): bool
    {
        return (new ReflectionMethod($className, 'onExit'))->class !== AbstractResolver::class
            || (new ReflectionMethod($className, 'exitScope'))->class !== AbstractResolver::class;
    }

    /**
     * Build the resolver for a node.
     *
     * @param \PhpParser\NodeAbstract $node Node to resolve
     * @return \Crustum\Investigator\NodeResolver\AbstractResolver
     */
    protected function resolveClassInstance(NodeAbstract $node): AbstractResolver
    {
        $className = $this->getClassName($node);

        if (!is_subclass_of($className, AbstractResolver::class)) {
            throw new RuntimeException('Unknown node resolver: ' . $className);
        }

        if (Debug::$logLevel >= Debug::TRACE) {
            Debug::log('Resolving Node: ' . $className . ' ' . $node->getStartLine());
        }

        return new $className($this, $this->docBlockParser, $this->reflector);
    }

    /**
     * Resolve a node with a scope, returning the type.
     *
     * Conditions flow through here as well as types, so the return stays
     * untyped like upstream.
     *
     * @param \PhpParser\NodeAbstract $node Node to resolve
     * @param \Crustum\Investigator\Analysis\Scope $scope Current scope
     * @return mixed
     */
    public function from(NodeAbstract $node, Scope $scope): mixed
    {
        return $this->fromWithScope($node, $scope)[0];
    }

    /**
     * Map a parser node class to its resolver class name.
     *
     * Callers verify the mapped name with is_subclass_of() before
     * instantiating it.
     *
     * @param \PhpParser\NodeAbstract $node Node to resolve
     * @return string
     */
    protected function getClassName(NodeAbstract $node): string
    {
        return $this->resolved[$node::class] ??= static::resolveClassName($node::class);
    }

    /**
     * Map a parser node class name to its resolver class name.
     *
     * Callers verify the mapped name with is_subclass_of() before
     * instantiating it.
     *
     * @param class-string $className Node class name
     * @return string
     */
    protected static function resolveClassName(string $className): string
    {
        $position = strpos($className, 'Node\\');

        $suffix = $position === false ? $className : substr($className, $position + 5);

        return 'Crustum\\Investigator\\NodeResolver\\' . $suffix;
    }
}
