<?php
declare(strict_types=1);

namespace Crustum\Investigator\Reflector;

use Cake\Core\Container;
use Cake\Core\ContainerInterface;
use Cake\Datasource\EntityInterface;
use Cake\Http\BaseApplication;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\Table;
use Crustum\Investigator\Analysis\Resolver as AnalysisResolver;
use Crustum\Investigator\Analysis\Scope;
use Crustum\Investigator\Analyzed\ClassLikeResult;
use Crustum\Investigator\Analyzed\MethodResult;
use Crustum\Investigator\Analyzed\PropertyResult;
use Crustum\Investigator\Analyzer\AnalyzedCache;
use Crustum\Investigator\Analyzer\Analyzer;
use Crustum\Investigator\Debug\Debug;
use Crustum\Investigator\Parser\DocBlockParser;
use Crustum\Investigator\Parser\Parser;
use Crustum\Investigator\Resolver\NodeResolver;
use Crustum\Investigator\Support\Util;
use Crustum\Investigator\Trait\LazilyLoadsDependenciesTrait;
use Crustum\Investigator\Type\ArrayType;
use Crustum\Investigator\Type\ClassType;
use Crustum\Investigator\Type\Contract\Type as TypeContract;
use Crustum\Investigator\Type\TemplateTagType;
use Crustum\Investigator\Type\Type;
use Crustum\Investigator\Type\UnionType;
use DateInterval;
use DatePeriod;
use DateTimeInterface;
use Exception;
use PhpParser\Node;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Stmt\TraitUse;
use ReflectionClass;
use ReflectionFunction;
use ReflectionIntersectionType;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionProperty;
use ReflectionType;
use ReflectionUnionType;
use Throwable;
use WeakMap;
use function Cake\Collection\collection;

/**
 * Reads declared and reflected types off analyzed and loaded classes.
 *
 * Coordinates the doc block parser, the analyzer, and the scope in progress to
 * answer what functions return, what properties hold, and what methods resolve
 * to, including methods reached through traits and parent classes.
 */
class Reflector
{
    use LazilyLoadsDependenciesTrait;

    /**
     * The plugin container shared by every class using LazilyLoadsDependenciesTrait.
     *
     * Trait static properties are copied per using class, so the container
     * lives here instead: a single entry point set once by the plugin
     * services and by the test bootstrap.
     *
     * @var \Cake\Core\ContainerInterface|null
     */
    protected static ?ContainerInterface $pluginContainer = null;

    /**
     * Hand the plugin container to every class using LazilyLoadsDependenciesTrait.
     *
     * @param \Cake\Core\ContainerInterface $container Plugin container
     * @return void
     */
    public static function setPluginContainer(ContainerInterface $container): void
    {
        static::$pluginContainer = $container;
    }

    /**
     * Read the shared plugin container.
     *
     * @return \Cake\Core\ContainerInterface
     */
    public static function pluginContainer(): ContainerInterface
    {
        return static::$pluginContainer ??= new Container();
    }

    /**
     * @var \Crustum\Investigator\Analysis\Scope
     */
    protected Scope $scope;

    /**
     * @var \Crustum\Investigator\Parser\DocBlockParser|null
     */
    protected ?DocBlockParser $docBlockParser = null;

    /**
     * @var \Crustum\Investigator\Resolver\NodeResolver|null
     */
    protected ?NodeResolver $nodeResolver = null;

    /**
     * @var \Crustum\Investigator\Parser\Parser|null
     */
    protected ?Parser $parser = null;

    /**
     * @var \Crustum\Investigator\Analyzer\Analyzer|null
     */
    protected ?Analyzer $analyzer = null;

    /**
     * @var \Crustum\Investigator\Analysis\Resolver|null
     */
    protected ?AnalysisResolver $appResolver = null;

    /**
     * @var array<string, \ReflectionClass<object>>
     */
    protected array $cachedClasses = [];

    /**
     * @var array<string, \ReflectionFunction>
     */
    protected array $cachedFunctions = [];

    /**
     * @var array<string, array<string, mixed>>
     */
    protected array $cachedMacros = [];

    /**
     * @var array<string, true>
     */
    protected array $resolvingMethods = [];

    /**
     * Methods analyzed ahead of the traversal, kept off the class result so
     * the traversal's own answer replaces them rather than merging into them.
     *
     * @var \WeakMap<\Crustum\Investigator\Analyzed\ClassLikeResult, array<string, \Crustum\Investigator\Analyzed\MethodResult|null>>|null
     */
    protected ?WeakMap $analyzedEarly = null;

    /**
     * @var array<string, bool>
     */
    protected array $resolved = [];

    /**
     * @var array<string, list<string>>
     */
    protected array $cachedTraitUseDocBlocks = [];

    /**
     * Attach the scope resolutions run against.
     *
     * @param \Crustum\Investigator\Analysis\Scope $scope Current scope
     * @return void
     */
    public function setScope(Scope $scope): void
    {
        $this->scope = $scope;
        $this->getDocBlockParser()->setScope($scope);
    }

    /**
     * Resolve the return types of a function call by name.
     *
     * @param string $name Function name
     * @param \PhpParser\Node\Expr\CallLike|null $node Call node
     * @return list<mixed>
     */
    public function functionReturnType(string $name, ?CallLike $node = null): array
    {
        if (!function_exists($name)) {
            return [Type::mixed()];
        }

        $returnTypes = [];
        $reflection = $this->reflectFunction($name);

        $known = $this->tryKnownFunctions($name, $node);

        if ($known !== null) {
            return $known;
        }

        if ($reflection->hasReturnType()) {
            $returnTypes[] = $this->returnType($reflection->getReturnType());
        }

        if ($reflection->getDocComment()) {
            $this->getDocBlockParser()->parseTemplateTags($reflection->getDocComment());

            array_push(
                $returnTypes,
                ...$this->getDocBlockParser()->parseReturn($reflection->getDocComment(), $node),
            );
        }

        return $returnTypes;
    }

    /**
     * Reflect a function by name, caching the reflection.
     *
     * @param string $name Function name
     * @return \ReflectionFunction
     */
    protected function reflectFunction(string $name): ReflectionFunction
    {
        return $this->cachedFunctions[$name] ??= new ReflectionFunction($name);
    }

    /**
     * Resolve the return of a known global helper.
     *
     * @param string $name Function name
     * @param \PhpParser\Node\Expr\CallLike|null $node Call node
     * @return list<mixed>|null
     */
    protected function tryKnownFunctions(string $name, ?CallLike $node = null): ?array
    {
        return match ($name) {
            'array_merge' => $this->handleFunctionArrayMerge($node),
            'compact' => $this->handleFunctionCompact($node),
            'app' => $this->handleFunctionApp($node),
            'get_class_vars' => $this->handleFunctionGetClassVars($node),
            default => null,
        };
    }

    /**
     * Resolve an `array_merge` call to the union of its array arguments.
     *
     * @param \PhpParser\Node\Expr\CallLike|null $node Call node
     * @return list<mixed>|null
     */
    protected function handleFunctionArrayMerge(?CallLike $node): ?array
    {
        /** @var \Cake\Collection\CollectionInterface<int, \PhpParser\Node\Arg|\PhpParser\Node\VariadicPlaceholder> $args */
        $args = collection($node->getArgs())->map(
            fn($arg): mixed => $this->preferReturnedLiteral(
                $arg->value,
                $this->getNodeResolver()->from($arg->value, $this->scope),
            ),
        );

        /** @var \Cake\Collection\CollectionInterface<int, \Crustum\Investigator\Type\ArrayType|\Crustum\Investigator\Type\UnionType> $args */
        $args = $args->filter(fn($arg): bool => Type::is($arg, ArrayType::class, UnionType::class));

        if ($args->every(fn($arg): bool => $arg instanceof ArrayType)) {
            $values = [];

            foreach ($args as $arg) {
                if ($arg instanceof ArrayType) {
                    $values = array_merge($values, $arg->value);
                }
            }

            return [Type::array($values)];
        }

        $possibilities = [];

        foreach ($args as $arg) {
            if ($arg instanceof UnionType) {
                $group = [];

                foreach ($arg->getTypes() as $type) {
                    if ($type instanceof ArrayType) {
                        $group[] = $type;
                    }
                }

                $possibilities[] = $group;
            } else {
                $possibilities[] = [$arg];
            }
        }

        /** @var \Cake\Collection\CollectionInterface<int, list<\Crustum\Investigator\Type\ArrayType>> $cartesian */
        $cartesian = collection($possibilities)->cartesianProduct();

        $results = [];

        foreach ($cartesian as $combination) {
            $merged = [];

            foreach ($combination as $item) {
                $merged = array_merge($merged, $item->value);
            }

            $results[] = Type::array($merged);
        }

        return [Type::union(...$results)];
    }

    /**
     * Resolve a `compact` call to the array of the named variables.
     *
     * @param \PhpParser\Node\Expr\CallLike|null $node Call node
     * @return list<mixed>|null
     */
    protected function handleFunctionCompact(?CallLike $node): ?array
    {
        /** @var \Cake\Collection\CollectionInterface<int, array<string, \Crustum\Investigator\Type\Contract\Type>|null> $mapped */
        $mapped = collection($node->getArgs())->map(function ($arg): ?array {
            if (!$arg instanceof Node\Arg || !$arg->value instanceof Node\Scalar\String_) {
                return null;
            }

            $arg->name = new Node\Identifier($arg->value->value);

            $state = $this->scope->state()->getAtLine($arg);

            return [$arg->value->value => $state?->type() ?? Type::mixed()];
        })->filter();

        $merged = [];

        foreach ($mapped->toList() as $item) {
            if (is_array($item)) {
                $merged = array_merge($merged, $item);
            }
        }

        return [Type::array($merged)];
    }

    /**
     * Resolve an `app` call to the application type or the requested binding.
     *
     * Container bindings are not statically introspectable, so a string
     * argument falls through to resolving the class name it names.
     *
     * @param \PhpParser\Node\Expr\CallLike|null $node Call node
     * @return list<mixed>|null
     */
    protected function handleFunctionApp(?CallLike $node): ?array
    {
        if (count($node->getArgs()) === 0) {
            return [new ClassType(BaseApplication::class)];
        }

        $firstArg = $node->getArgs()[0];

        return [
            $this->getNodeResolver()->from(
                $firstArg->value,
                $this->scope,
            ),
        ];
    }

    /**
     * Resolve a `get_class_vars` call to the public properties of the class.
     *
     * @param \PhpParser\Node\Expr\CallLike|null $node Call node
     * @return list<mixed>|null
     */
    protected function handleFunctionGetClassVars(?CallLike $node): ?array
    {
        $result = $this->getNodeResolver()->from(
            $node->getArgs()[0]->value,
            $this->scope,
        );

        if (!$result instanceof ClassType) {
            return null;
        }

        $reflection = $this->reflectClass($result->value);

        $reflectedProperties = $reflection->getProperties(ReflectionProperty::IS_PUBLIC);

        $properties = [];

        foreach ($reflectedProperties as $property) {
            $properties[$property->getName()] = $this->propertyType($property->getName(), $result->value);
        }

        return [Type::array($properties)];
    }

    /**
     * Resolve the type of a property on a class.
     *
     * @param string $name Property name
     * @param \Crustum\Investigator\Type\ClassType|string $class Class name or type
     * @param \PhpParser\Node|null $node Reference node
     * @return \Crustum\Investigator\Type\Contract\Type|null
     */
    public function propertyType(string $name, ClassType|string $class, ?Node $node = null): ?TypeContract
    {
        $reflection = $this->reflectClass($class);

        if ($reflection->getName() === DateInterval::class) {
            return match ($name) {
                'd' => Type::int(),
                'days' => Type::int(),
                'f' => Type::float(),
                'h' => Type::int(),
                'i' => Type::int(),
                'invert' => Type::int(),
                'm' => Type::int(),
                's' => Type::int(),
                'y' => Type::int(),
                default => null,
            };
        }

        if ($reflection->getName() === DatePeriod::class) {
            return match ($name) {
                'current' => Type::from(DateTimeInterface::class),
                'end' => Type::from(DateTimeInterface::class),
                'include_end_date' => Type::bool(),
                'include_start_date' => Type::bool(),
                'interval' => Type::from(DateInterval::class),
                'recurrences' => Type::int(),
                'start' => Type::from(DateTimeInterface::class),
                default => null,
            };
        }

        if ($reflection->hasProperty($name)) {
            $propertyReflection = $reflection->getProperty($name);

            $docComment = $propertyReflection->getDocComment();

            if ($docComment !== false) {
                $result = $this->getDocBlockParser()->parseVar($docComment);

                if ($result instanceof TypeContract) {
                    return $result;
                }
            }

            if ($propertyReflection->hasType()) {
                return $this->returnType($propertyReflection->getType());
            }

            if ($propertyReflection->isStatic() && $propertyReflection->hasDefaultValue()) {
                return Type::from($propertyReflection->getValue());
            }
        }

        $reflections = [$reflection, ...$reflection->getTraits()];
        $current = $reflection;

        while ($current->getParentClass()) {
            $reflections[] = $current->getParentClass();
            $current = $current->getParentClass();
        }

        foreach ($reflections as $ref) {
            if ($ref->getDocComment()) {
                $result = $this->getDocBlockParser()->parseProperties($ref->getDocComment());

                if (array_key_exists($name, $result)) {
                    return $result[$name]['type'];
                }
            }
        }

        if ($this->isModelLike($reflection) && $reflection->hasMethod($name)) {
            return Type::union(...$this->methodReturnType($class, $name));
        }

        if ($reflection->getName() === 'BackedEnum' && $name === 'value') {
            return Type::union(Type::string(), Type::int());
        }

        if ($this->scope->entityName() !== $reflection->getName()) {
            $fileName = $reflection->getFileName();

            if ($fileName === false) {
                return null;
            }

            $analyzed = $this->getAnalyzer()->analyze($fileName);
            $scope = $analyzed->analyzed();

            return $scope->state()->properties()->get($name);
        }

        return $this->scope->state()->properties()->get($name);
    }

    /**
     * Whether a reflected class behaves like an ORM model for property reads.
     *
     * CakePHP has no Eloquent base model; tables and entities carrying
     * behaviour read through their relations the same way.
     *
     * @param \ReflectionClass<object> $reflection Reflected class
     * @return bool
     */
    protected function isModelLike(ReflectionClass $reflection): bool
    {
        return $reflection->isSubclassOf(Table::class)
            || $reflection->implementsInterface(EntityInterface::class);
    }

    /**
     * Resolve the type of a class constant.
     *
     * @param string $constant Constant name
     * @param \Crustum\Investigator\Type\ClassType|string $class Class name or type
     * @param \PhpParser\Node|null $node Reference node
     * @return \Crustum\Investigator\Type\Contract\Type|null
     */
    public function constantType(string $constant, ClassType|string $class, ?Node $node = null): ?TypeContract
    {
        try {
            $reflection = $this->reflectClass($class);
        } catch (Throwable $throwable) {
            Debug::error($throwable, 'Error reflecting class');

            return null;
        }

        if (!$reflection->hasConstant($constant)) {
            return null;
        }

        $constantValue = $reflection->getConstant($constant);

        if ($reflection->isEnum()) {
            return Type::from($constantValue->value);
        }

        return Type::from($constantValue);
    }

    /**
     * Resolve the return types of a method on a class.
     *
     * @param \Crustum\Investigator\Type\ClassType|string $class Class name or type
     * @param string $method Method name
     * @param \PhpParser\Node\Expr\CallLike|null $node Reference node
     * @return list<mixed>
     */
    public function methodReturnType(ClassType|string $class, string $method, ?CallLike $node = null): array
    {
        $className = $class instanceof ClassType ? $class->value : $class;
        $reflection = $this->reflectClass($class);

        $scopeToRestore = null;

        if ($this->scope->entityName() !== $reflection->getName()) {
            $fileName = $reflection->getFileName();
            if (is_string($fileName) && self::isVendorPath($fileName)) {
                $scopeToRestore = $this->scope;
                $this->setScope(new Scope());
            } else {
                $scope = is_string($fileName) ? $this->getAnalyzer()->analyze($fileName)->analyzed() : null;

                if ($scope instanceof Scope) {
                    $scopeToRestore = $this->scope;
                    $this->setScope($scope);
                }
            }
        }

        if ($class instanceof ClassType && count($class->genericTypes()) > 0) {
            $templateTags = $this->scope->getTemplateTags();

            if (count($templateTags) === 0 && $reflection->getDocComment()) {
                $this->getDocBlockParser()->parseTemplateTags($reflection->getDocComment());
                $templateTags = $this->scope->getTemplateTags();
            }

            if (count($templateTags) > 0) {
                $genericTypes = $class->genericTypes();
                $overriddenTags = array_map(
                    fn($index, $tag) => isset($genericTypes[$index])
                        ? new TemplateTagType($tag->name, $genericTypes[$index], $tag->default, $tag->lowerBound, $tag->description)
                        : $tag,
                    array_keys($templateTags),
                    $templateTags,
                );

                $scopeToRestore ??= $this->scope;
                $tempScope = clone $this->scope;
                $tempScope->setTemplateTags($overriddenTags);
                $tempScope->setReceiverType($class);
                $this->setScope($tempScope);

                $this->resolveUseTraitBindings($reflection);
            }
        }

        try {
            $scopeResult = $this->scope->result();

            if ($this->isModelLike($reflection) && $scopeResult instanceof ClassLikeResult && $scopeResult->hasProperty($method)) {
                $property = $scopeResult->getProperty($method);

                if ($property instanceof PropertyResult) {
                    return [$property->type];
                }
            }

            $returnTypes = [];

            $methodReflection = $reflection->hasMethod($method) ? $reflection->getMethod($method) : null;

            if ($methodReflection instanceof ReflectionMethod) {
                $method = $methodReflection->getName();

                if ($methodReflection->hasReturnType()) {
                    $returnTypes[] = $this->returnType($methodReflection->getReturnType());
                }

                $methodDocComment = $methodReflection->getDocComment();

                if ($methodDocComment !== false && $methodDocComment !== '') {
                    array_push(
                        $returnTypes,
                        ...$this->parseDocBlock($methodDocComment),
                        ...$this->parseDocBlock($methodDocComment, $node),
                    );
                }
            }

            if ($reflection->getDocComment()) {
                array_push(
                    $returnTypes,
                    ...$this->parseDocBlock($reflection->getDocComment(), $node),
                );
            }

            if (count($returnTypes) === 0 && $this->isModelLike($reflection)) {
                array_push(
                    $returnTypes,
                    ...$this->methodReturnType(SelectQuery::class, $method, $node),
                );
            }

            if (count($returnTypes) === 0 && $reflection->getDocComment()) {
                $mixins = $this->getDocBlockParser()->parseMixins($reflection->getDocComment());

                foreach ($mixins as $mixin) {
                    if (!$mixin instanceof ClassType) {
                        continue;
                    }

                    try {
                        $mixinReflection = $this->reflectClass($mixin->value);
                    } catch (Throwable) {
                        continue;
                    }

                    if ($mixinReflection->hasMethod($method)) {
                        array_push($returnTypes, ...$this->methodReturnType($mixin->value, $method, $node));
                        break;
                    }
                }
            }

            $methodScope = $this->classScope($this->scope);

            if ($methodScope instanceof Scope) {
                $methodResult = $methodScope->result();

                if (
                    $methodResult instanceof ClassLikeResult
                    && $methodResult->name() === $reflection->getName()
                    && $methodReflection instanceof ReflectionMethod
                ) {
                    $analyzedMethod = $methodResult->getMethod($method);
                    $declaresMethod = $methodReflection->getDeclaringClass()->getName() === $reflection->getName();

                    if (
                        !$analyzedMethod instanceof MethodResult
                        && $declaresMethod
                        && $this->containsResourceType(Type::union(...$returnTypes))
                    ) {
                        $analyzedMethod = $this->analyzeMethodNow($methodReflection, $methodScope);
                    }

                    $inferred = $analyzedMethod?->returnType();

                    if ($inferred instanceof TypeContract && $this->containsResourceType($inferred)) {
                        $returnTypes[] = $inferred;
                        $returnTypes = [Type::collapse(Type::union(...$returnTypes))];
                    }
                }
            }

            if (count($returnTypes) > 0) {
                return $returnTypes;
            }

            $macroName = $node instanceof CallLike ? $this->macroName($node) : null;

            if ($macroName === null || !$reflection->isInstantiable() || !$this->hasMacro($className, $macroName)) {
                return [Type::mixed()];
            }

            return $this->cachedMacros[$className][$macroName] ??= $this->resolveMacro($reflection, $macroName);
        } finally {
            if ($scopeToRestore instanceof Scope) {
                $this->setScope($scopeToRestore);
            }
        }
    }

    /**
     * Whether a type involves an API resource response.
     *
     * CakePHP has no resource base class yet; the resource model lands with
     * the resource analyzer, which re-enables this check.
     *
     * @param \Crustum\Investigator\Type\Contract\Type $type Type to check
     * @return bool
     */
    protected function containsResourceType(TypeContract $type): bool
    {
        return false;
    }

    /**
     * Trade a type that names no keys for the array literal the call behind it
     * returns, where there is one to find.
     *
     * @param \PhpParser\Node\Expr $expr Call expression
     * @param mixed $resolved Resolved type
     * @return mixed
     */
    public function preferReturnedLiteral(Node\Expr $expr, mixed $resolved): mixed
    {
        if ($resolved instanceof ArrayType && $resolved->value !== []) {
            return $resolved;
        }

        if (!$expr instanceof CallLike) {
            return $resolved;
        }

        return $this->returnedArrayLiteral($expr) ?? $resolved;
    }

    /**
     * Find the array literal a call on the analyzed class itself returns.
     *
     * Only methods of the class, its traits, and its parents are considered;
     * a method that calls itself has no answer of its own to build on yet.
     * Static calls resolve the same way when the target lives outside
     * vendor code: application helpers (page objects returning props arrays)
     * are analyzed from their own file, never hardcoded by name.
     *
     * @param \PhpParser\Node\Expr\CallLike $call Call node
     * @return \Crustum\Investigator\Type\ArrayType|null
     */
    protected function returnedArrayLiteral(Node\Expr\CallLike $call): ?ArrayType
    {
        if (!$call instanceof Node\Expr\MethodCall && !$call instanceof Node\Expr\StaticCall) {
            return null;
        }

        if (!$call->name instanceof Node\Identifier) {
            return null;
        }

        $methodName = $call->name->name;

        if ($call instanceof Node\Expr\StaticCall) {
            if (!$call->class instanceof Node\Name) {
                return null;
            }

            return $this->staticReturnedArrayLiteral($call->class->toString(), $methodName);
        }

        if (!$call->var instanceof Node\Expr\Variable || $call->var->name !== 'this') {
            return null;
        }

        if ($methodName === $this->scope->methodName()) {
            return null;
        }

        try {
            $reflection = $this->reflectClass($this->scope->entityName() ?? '');
        } catch (Throwable) {
            return null;
        }

        if (!$reflection->hasMethod($methodName)) {
            return null;
        }

        return $this->arrayLiteral($this->analyzedMethod($reflection->getMethod($methodName)));
    }

    /**
     * Find the array literal a static helper call returns.
     *
     * The target resolves through scope imports like any other name; only
     * non-vendor files are analyzed, so framework code keeps resolving from
     * signatures and docblocks. A static helper calling back into the method
     * being analyzed has no answer of its own yet.
     *
     * @param string $class Class name as written
     * @param string $method Method name
     * @return \Crustum\Investigator\Type\ArrayType|null
     */
    protected function staticReturnedArrayLiteral(string $class, string $method): ?ArrayType
    {
        if (
            $this->scope->entityName() !== null
            && $method === $this->scope->methodName()
            && $this->scope->getUse($class) === $this->scope->entityName()
        ) {
            return null;
        }

        try {
            $reflection = $this->reflectClass($this->scope->getUse($class));
        } catch (Throwable) {
            return null;
        }

        $fileName = $reflection->getFileName();

        if (!is_string($fileName) || self::isVendorPath($fileName)) {
            return null;
        }

        if (!$reflection->hasMethod($method)) {
            return null;
        }

        try {
            return $this->arrayLiteral($this->analyzedMethod($reflection->getMethod($method)));
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Read the array literal a method result holds, if any.
     *
     * @param \Crustum\Investigator\Analyzed\MethodResult|null $method Method result
     * @return \Crustum\Investigator\Type\ArrayType|null
     */
    protected function arrayLiteral(?MethodResult $method): ?ArrayType
    {
        $returned = $method?->returnType();

        return $returned instanceof ArrayType && $returned->value !== [] ? $returned : null;
    }

    /**
     * Whether a node is a method call on the analyzed class itself.
     *
     * @param \PhpParser\Node\Expr\CallLike $node Call node
     * @return bool
     * @phpstan-assert-if-true \PhpParser\Node\Expr\MethodCall $node
     */
    protected function isCalledOnThis(Node\Expr\CallLike $node): bool
    {
        return $node instanceof Node\Expr\MethodCall
            && $node->var instanceof Node\Expr\Variable
            && $node->var->name === 'this';
    }

    /**
     * Read what analysis made of a method, from the file it is written in.
     *
     * A method that comes from a trait or a parent class is read from that
     * trait's or parent's own file. The file being analyzed has no finished
     * result to ask yet: methods above the one in hand have been through, and
     * one further down has not.
     *
     * @param \ReflectionMethod $method Method to read
     * @return \Crustum\Investigator\Analyzed\MethodResult|null
     */
    public function analyzedMethod(ReflectionMethod $method): ?MethodResult
    {
        $path = $method->getFileName();

        if (!$path) {
            return null;
        }

        $scope = $this->scope ?? null;

        if (AnalyzedCache::isInProgress($path)) {
            $classScope = $scope instanceof Scope ? $this->classScope($scope) : null;
            $result = $classScope?->result();

            if (!$result instanceof ClassLikeResult || $result->filePath() !== $path) {
                return null;
            }

            return $result->getMethod($method->getName())
                ?? $this->analyzeMethodNow($method, $classScope);
        }

        try {
            $result = $this->getAnalyzer()->analyze($path)->result();
        } finally {
            if ($scope instanceof Scope) {
                $this->setScope($scope);
            }
        }

        return $result instanceof ClassLikeResult ? $result->getMethod($method->getName()) : null;
    }

    /**
     * Analyze one method of the class in progress ahead of the traversal.
     *
     * A method that needs its own answer before the file reaches it, used for
     * resource shapes and for members that need each other without cycling
     * forever. A method already on the result is one marked to be left out,
     * which has no answer to give.
     *
     * @param \ReflectionMethod $method Method to analyze
     * @param \Crustum\Investigator\Analysis\Scope $classScope Class scope
     * @return \Crustum\Investigator\Analyzed\MethodResult|null
     */
    protected function analyzeMethodNow(ReflectionMethod $method, Scope $classScope): ?MethodResult
    {
        $result = $classScope->result();

        if (!$result instanceof ClassLikeResult) {
            return null;
        }

        $name = $method->getName();
        $early = ($this->analyzedEarly ??= new WeakMap())[$result] ?? [];

        if (array_key_exists($name, $early)) {
            return $early[$name];
        }

        $key = $result->name() . '::' . $name;

        if (isset($this->resolvingMethods[$key]) || $result->method($name) instanceof MethodResult) {
            return null;
        }

        $this->resolvingMethods[$key] = true;
        $currentScope = $this->scope;

        try {
            $analyzed = $this->getParser()->parseMethod($method, $classScope);
            $this->analyzedEarly[$result] = [...$this->analyzedEarly[$result] ?? [], $name => $analyzed];

            return $analyzed;
        } finally {
            $result->forgetMethod($name);
            unset($this->resolvingMethods[$key]);
            $this->setScope($currentScope);
        }
    }

    /**
     * Walk to the scope holding a class-like result.
     *
     * @param \Crustum\Investigator\Analysis\Scope|null $scope Inner scope
     * @return \Crustum\Investigator\Analysis\Scope|null
     */
    protected function classScope(?Scope $scope): ?Scope
    {
        while ($scope instanceof Scope && !$scope->result() instanceof ClassLikeResult) {
            $scope = $scope->parent();
        }

        return $scope;
    }

    /**
     * Read `@use Trait<Type>` bindings into the scope as template mappings.
     *
     * Methods defined in a trait that reference the trait's own template
     * params resolve them to the concrete types passed at the use site.
     *
     * @param \ReflectionClass<object> $reflection Reflected class
     * @return void
     */
    protected function resolveUseTraitBindings(ReflectionClass $reflection): void
    {
        $fileName = $reflection->getFileName();

        if (!$fileName || !file_exists($fileName)) {
            return;
        }

        $useBindings = $this->parseTraitUseBindings($reflection, $fileName);

        if ($useBindings === []) {
            return;
        }

        $additionalTags = [];

        foreach ($useBindings as $traitName => $boundTypes) {
            try {
                $traitReflection = $this->reflectClass($traitName);
            } catch (Throwable) {
                continue;
            }

            $traitParamNames = $this->getDocBlockParser()->getTemplateTagNames(
                $traitReflection->getDocComment() ?: '',
            );

            foreach ($traitParamNames as $index => $paramName) {
                $boundType = $boundTypes[$index] ?? null;

                if ($boundType !== null && !$this->scope->getTemplateTag($paramName)) {
                    $additionalTags[] = new TemplateTagType($paramName, $boundType, null, null, null);
                }
            }
        }

        if ($additionalTags !== []) {
            $this->scope->setTemplateTags([...$this->scope->getTemplateTags(), ...$additionalTags]);
        }
    }

    /**
     * Parse the `@use Trait<Type>` bindings declared in a file.
     *
     * @param \ReflectionClass<object> $reflection Reflected class
     * @param string $fileName File to parse
     * @return array<string, list<\Crustum\Investigator\Type\Contract\Type>>
     */
    protected function parseTraitUseBindings(ReflectionClass $reflection, string $fileName): array
    {
        $bindings = [];

        foreach ($this->traitUseDocBlocks($fileName) as $docBlock) {
            foreach ($this->getDocBlockParser()->parseUsesTags($docBlock) as $useType) {
                if (!$useType instanceof ClassType || count($useType->genericTypes()) === 0) {
                    continue;
                }

                $bound = [];

                foreach ($useType->genericTypes() as $genericType) {
                    if (!$genericType instanceof TypeContract) {
                        continue;
                    }

                    $bound[] = $genericType;
                }

                if ($bound !== []) {
                    $bindings[$useType->value] = $bound;
                }
            }
        }

        return $bindings;
    }

    /**
     * Read the `@use` doc blocks on a file's trait use statements.
     *
     * Parsing the file to find them is the slowest part of resolving a generic
     * method call, and a file's doc blocks cannot change during a run, so they
     * are cached. Resolving the tags is not cached, because that depends on the
     * scope in use at the time.
     *
     * @param string $fileName File to parse
     * @return list<string>
     */
    protected function traitUseDocBlocks(string $fileName): array
    {
        if (isset($this->cachedTraitUseDocBlocks[$fileName])) {
            return $this->cachedTraitUseDocBlocks[$fileName];
        }

        return $this->cachedTraitUseDocBlocks[$fileName] = $this->findTraitUseDocBlocks($fileName);
    }

    /**
     * Find the `@use` doc blocks on a file's trait use statements.
     *
     * @param string $fileName File to parse
     * @return list<string>
     */
    protected function findTraitUseDocBlocks(string $fileName): array
    {
        try {
            $nodes = $this->getParser()->parseFile($fileName);
        } catch (Throwable) {
            return [];
        }

        $docBlocks = [];

        /** @var list<\PhpParser\Node\Stmt\TraitUse> $traitUseNodes */
        $traitUseNodes = $this->getParser()->nodeFinder()->findInstanceOf($nodes, TraitUse::class);

        foreach ($traitUseNodes as $traitUseNode) {
            $docComment = $traitUseNode->getDocComment();

            if (!$docComment) {
                continue;
            }

            $text = $docComment->getText();

            if (str_contains($text, '@use')) {
                $docBlocks[] = $text;
            }
        }

        return $docBlocks;
    }

    /**
     * Resolve a macro recorded on a class.
     *
     * @param \ReflectionClass<object> $reflection Reflected class
     * @param string $macroName Macro name
     * @return list<mixed>
     */
    protected function resolveMacro(ReflectionClass $reflection, string $macroName): array
    {
        $fileName = $reflection->getFileName();

        if ($fileName === false) {
            return [Type::mixed()];
        }

        $analyzed = $this->getAnalyzer()->analyze($fileName);

        $reflectionProperty = $reflection->getProperty('macros');
        $macros = $reflectionProperty->getValue($reflection);

        $funcReflection = new ReflectionFunction($macros[$macroName]);

        $funcFileName = $funcReflection->getFilename();

        if ($funcFileName === false) {
            return [Type::mixed()];
        }

        $analyzed = $this->getAnalyzer()->analyze($funcFileName);

        $macroResolution = $analyzed->analyzed()->macro($reflection->getName(), $macroName);

        if ($macroResolution instanceof TypeContract) {
            return [$macroResolution];
        }

        return [Type::mixed()];
    }

    /**
     * Resolve a reflection type to a type.
     *
     * @param \ReflectionType|null $returnType Reflected type
     * @return \Crustum\Investigator\Type\Contract\Type|null
     */
    public function returnType(?ReflectionType $returnType): ?TypeContract
    {
        if ($returnType instanceof ReflectionNamedType) {
            if (in_array($returnType->getName(), ['static', 'self'], true)) {
                return Type::from($this->scope->entityName());
            }

            return Type::from($returnType->getName())->nullable($returnType->allowsNull());
        }

        if ($returnType instanceof ReflectionUnionType) {
            $members = [];

            foreach ($returnType->getTypes() as $type) {
                if ($type instanceof ReflectionNamedType) {
                    $members[] = Type::from($type->getName())->nullable($type->allowsNull());
                } else {
                    $members[] = Type::mixed();
                }
            }

            return Type::union(...$members);
        }

        if ($returnType instanceof ReflectionIntersectionType) {
            $members = [];

            foreach ($returnType->getTypes() as $type) {
                if (
                    !$type instanceof ReflectionNamedType
                    && !$type instanceof ReflectionUnionType
                    && !$type instanceof ReflectionIntersectionType
                ) {
                    continue;
                }

                $resolved = $this->returnType($type);

                if ($resolved instanceof TypeContract) {
                    $members[] = $resolved->nullable($type->allowsNull());
                }
            }

            return Type::intersection(...$members);
        }

        return null;
    }

    /**
     * Resolve the doc block type of a method parameter.
     *
     * @param \PhpParser\Node\Param $node Parameter node
     * @param string $className Declaring class name
     * @param string $methodName Method name
     * @return \Crustum\Investigator\Type\Contract\Type|null
     */
    public function paramType(Node\Param $node, string $className, string $methodName): ?TypeContract
    {
        $reflection = $this->reflectClass($className);
        $methodReflection = $reflection->getMethod($methodName);

        $docBlock = $methodReflection->getDocComment();

        if ($docBlock !== false) {
            if (!$node->var instanceof Node\Expr\Variable || !is_string($node->var->name)) {
                return null;
            }

            $result = $this->getDocBlockParser()->parseParam($docBlock, $node->var->name);

            if ($result instanceof TypeContract) {
                return $result;
            }
        }

        return null;
    }

    /**
     * Resolve the return tags of a doc block.
     *
     * @param string $docBlock Doc block text
     * @param \PhpParser\Node\Expr\CallLike|null $node Reference node
     * @return list<mixed>
     */
    protected function parseDocBlock(string $docBlock, ?CallLike $node = null): array
    {
        if (!$docBlock) {
            return [];
        }

        return $this->getDocBlockParser()->parseReturn($docBlock, $node);
    }

    /**
     * Reflect a class by name or type, caching the reflection.
     *
     * @param \Crustum\Investigator\Type\ClassType|string $class Class name or type
     * @return \ReflectionClass<object>
     */
    public function reflectClass(ClassType|string $class): ReflectionClass
    {
        $className = $class instanceof ClassType ? $class->value : $class;

        return $this->cachedClasses[$className] ??= $this->resolveReflectedClass($className);
    }

    /**
     * Whether a reflected file belongs to Composer dependencies.
     *
     * Bodies of vendor files are never analyzed: signatures resolve from
     * native reflection and docblocks alone. Analyzing them would drag the
     * whole framework (including its file cycles) into every run, while
     * verbs, validators, and renders only ever come from app files.
     *
     * @param string $fileName Reflected file path
     * @return bool
     */
    protected static function isVendorPath(string $fileName): bool
    {
        return str_contains(str_replace('\\', '/', $fileName), '/vendor/');
    }

    /**
     * Reflect a class by name, resolving imports and aliases first.
     *
     * @param string $className Class name
     * @return \ReflectionClass<object>
     * @throws \Exception When the class does not exist
     */
    protected function resolveReflectedClass(string $className): ReflectionClass
    {
        $className = Util::resolveValidClass($className, $this->scope);
        $className = Util::resolveClass($className);

        if (!class_exists($className) && !interface_exists($className) && !trait_exists($className) && !enum_exists($className)) {
            throw new Exception('Class does not exist: ' . $className);
        }

        return new ReflectionClass($className);
    }

    /**
     * Whether the class recorded a macro under a name.
     *
     * @param string $className Class name
     * @param string $macroName Macro name
     * @return bool
     */
    protected function hasMacro(string $className, string $macroName): bool
    {
        try {
            return method_exists($className, 'hasMacro') && $className::hasMacro($macroName);
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Read the macro name off a call node, if it names one.
     *
     * @param \PhpParser\Node $node Call node
     * @return string|null
     */
    protected function macroName(Node $node): ?string
    {
        $name = match (true) {
            $node instanceof Node\Expr\MethodCall,
            $node instanceof Node\Expr\NullsafeMethodCall,
            $node instanceof Node\Expr\StaticCall => $node->name,
            default => null,
        };

        return $name instanceof Node\Identifier ? $name->name : null;
    }
}
