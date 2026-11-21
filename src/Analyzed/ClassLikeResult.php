<?php
declare(strict_types=1);

namespace Crustum\Investigator\Analyzed;

use Cake\Datasource\EntityInterface;
use Crustum\Investigator\Analysis\EntityType;
use Crustum\Investigator\Trait\HasIgnoreMarkerTrait;
use Crustum\Investigator\Type\Type;
use JsonSerializable;

/**
 * The analyzed shape of a class-like declaration.
 *
 * Holds methods, properties, and constants keyed by name, plus the hierarchy
 * and imports the declaration was read with.
 */
class ClassLikeResult
{
    use HasIgnoreMarkerTrait;

    /**
     * @var array<string, \Crustum\Investigator\Analyzed\PropertyResult>
     */
    protected array $properties = [];

    /**
     * @var array<string, \Crustum\Investigator\Analyzed\ConstantResult>
     */
    protected array $constants = [];

    /**
     * @var list<string>
     */
    protected array $traits = [];

    /**
     * @var array<string, \Crustum\Investigator\Analyzed\MethodResult>
     */
    protected array $methods = [];

    /**
     * @var bool
     */
    protected bool $arrayable = false;

    /**
     * @param string $name Class-like name
     * @param string|null $namespace Declaring namespace
     * @param list<string> $extends Extended class names
     * @param list<string> $implements Implemented interface names
     * @param array<string, string> $uses Imported names keyed by alias
     * @param string $filePath Path of the analyzed file
     * @param \Crustum\Investigator\Analysis\EntityType $entityType Kind of declaration
     */
    public function __construct(
        protected string $name,
        protected ?string $namespace,
        protected array $extends,
        protected array $implements,
        protected array $uses,
        protected string $filePath,
        protected EntityType $entityType,
    ) {
    }

    /**
     * Read the type of a class-like declaration.
     *
     * @return \Crustum\Investigator\Analysis\EntityType
     */
    public function entityType(): EntityType
    {
        return $this->entityType;
    }

    /**
     * Whether the declaration is an interface.
     *
     * @return bool
     */
    public function isInterface(): bool
    {
        return $this->entityType === EntityType::INTERFACE_TYPE;
    }

    /**
     * Whether the declaration is a class.
     *
     * @return bool
     */
    public function isClass(): bool
    {
        return $this->entityType === EntityType::CLASS_TYPE;
    }

    /**
     * Read the analyzed file path.
     *
     * @return string
     */
    public function filePath(): string
    {
        return $this->filePath;
    }

    /**
     * Read the class-like name.
     *
     * @return string
     */
    public function name(): string
    {
        return $this->name;
    }

    /**
     * Read the declaring namespace.
     *
     * @return string|null
     */
    public function namespace(): ?string
    {
        return $this->namespace;
    }

    /**
     * Whether the declaration implements JsonSerializable.
     *
     * @return bool
     */
    public function isJsonSerializable(): bool
    {
        return in_array(JsonSerializable::class, $this->implements, true);
    }

    /**
     * Whether the declaration converts to an array.
     *
     * CakePHP has no Arrayable contract; the entity interface, whose
     * implementations expose `toArray()`, is the equivalent surface.
     *
     * @return bool
     */
    public function isArrayable(): bool
    {
        return in_array(EntityInterface::class, $this->implements, true);
    }

    /**
     * Read the jsonSerialize method of a serializable declaration.
     *
     * @return \Crustum\Investigator\Analyzed\MethodResult|null
     */
    public function asJson(): ?MethodResult
    {
        if (!$this->isJsonSerializable()) {
            return null;
        }

        return $this->getMethod('jsonSerialize');
    }

    /**
     * Read the toArray method of an arrayable declaration.
     *
     * @return \Crustum\Investigator\Analyzed\MethodResult|null
     */
    public function asArray(): ?MethodResult
    {
        if (!$this->isArrayable()) {
            return null;
        }

        return $this->getMethod('toArray');
    }

    /**
     * Add a method, merging return types when the name already exists.
     *
     * @param \Crustum\Investigator\Analyzed\MethodResult $method Method to add
     * @return void
     */
    public function addMethod(MethodResult $method): void
    {
        if (isset($this->methods[$method->name()])) {
            $existing = $this->methods[$method->name()];

            if ($existing->isModelRelation()) {
                $method->flagAsModelRelation();
            }

            if ($existing->ignoreMarker() !== null) {
                $method->flagAsIgnored($existing->ignoreMarker());
            }

            $existingTypes = array_column($existing->returnTypes(), 'type');
            $newTypes = array_column($method->returnTypes(), 'type');
            $mergedType = Type::union(...$existingTypes, ...$newTypes);

            $method->addReturnType($mergedType, 0);
        }

        $this->methods[$method->name()] = $method;
    }

    /**
     * Read the extended names, or check some of them.
     *
     * @param string ...$extends Names to check
     * @return ($extends is empty ? list<string> : bool) Full list when called without arguments, check result otherwise
     */
    public function extends(string ...$extends): array|bool
    {
        if ($extends === []) {
            return $this->extends;
        }

        return count(array_intersect($extends, $this->extends)) > 0;
    }

    /**
     * Read the implemented names, or check some of them.
     *
     * @param string ...$implements Names to check
     * @return ($implements is empty ? list<string> : bool) Full list when called without arguments, check result otherwise
     */
    public function implements(string ...$implements): array|bool
    {
        if ($implements === []) {
            return $this->implements;
        }

        return count(array_intersect($implements, $this->implements)) > 0;
    }

    /**
     * Whether a visible method with the name exists.
     *
     * Every way of reading a member out of a result hides the ones marked to
     * be left out: looking one up by name as much as listing them. A caller that
     * needs to see past that, to read a marker rather than act on one, asks for
     * it by name through method() or property().
     *
     * @param string $name Method name
     * @return bool
     */
    public function hasMethod(string $name): bool
    {
        return $this->getMethod($name) instanceof MethodResult;
    }

    /**
     * Read a visible method by name.
     *
     * @param string $name Method name
     * @return \Crustum\Investigator\Analyzed\MethodResult|null
     */
    public function getMethod(string $name): ?MethodResult
    {
        $method = $this->method($name);

        return !$method instanceof MethodResult || $method->isIgnored() ? null : $method;
    }

    /**
     * Read a method by name, including ignored ones.
     *
     * @param string $name Method name
     * @return \Crustum\Investigator\Analyzed\MethodResult|null
     */
    public function method(string $name): ?MethodResult
    {
        return $this->methods[$name] ?? null;
    }

    /**
     * Forget a method by name.
     *
     * @param string $name Method name
     * @return void
     */
    public function forgetMethod(string $name): void
    {
        unset($this->methods[$name]);
    }

    /**
     * Whether a visible property with the name exists.
     *
     * @param string $name Property name
     * @return bool
     */
    public function hasProperty(string $name): bool
    {
        return $this->getProperty($name) instanceof PropertyResult;
    }

    /**
     * Read a visible property by name.
     *
     * @param string $name Property name
     * @return \Crustum\Investigator\Analyzed\PropertyResult|null
     */
    public function getProperty(string $name): ?PropertyResult
    {
        $property = $this->property($name);

        return !$property instanceof PropertyResult || $property->isIgnored() ? null : $property;
    }

    /**
     * Read a property by name, including ignored ones.
     *
     * @param string $name Property name
     * @return \Crustum\Investigator\Analyzed\PropertyResult|null
     */
    public function property(string $name): ?PropertyResult
    {
        return $this->properties[$name] ?? null;
    }

    /**
     * Read the visible methods.
     *
     * @return array<string, \Crustum\Investigator\Analyzed\MethodResult>
     */
    public function publicMethods(): array
    {
        return array_filter(
            $this->methods,
            fn(MethodResult $method): bool => !$method->isIgnored(),
        );
    }

    /**
     * Read the visible public properties.
     *
     * @return list<\Crustum\Investigator\Analyzed\PropertyResult>
     */
    public function publicProperties(): array
    {
        return array_values(
            array_filter(
                $this->properties,
                fn(PropertyResult $property): bool => $property->visibility === 'public' && !$property->isIgnored(),
            ),
        );
    }

    /**
     * Add a property.
     *
     * @param \Crustum\Investigator\Analyzed\PropertyResult $property Property to add
     * @return void
     */
    public function addProperty(PropertyResult $property): void
    {
        $this->properties[$property->name] = $property;
    }

    /**
     * Read every method, including the ones marked to be left out.
     *
     * Callers acting on a result want publicMethods(); this is for describing one.
     *
     * @return array<string, \Crustum\Investigator\Analyzed\MethodResult>
     */
    public function methods(): array
    {
        return $this->methods;
    }

    /**
     * Read every property, including the ones marked to be left out.
     *
     * @return array<string, \Crustum\Investigator\Analyzed\PropertyResult>
     */
    public function properties(): array
    {
        return $this->properties;
    }

    /**
     * Whether a constant with the name exists.
     *
     * @param string $name Constant name
     * @return bool
     */
    public function hasConstant(string $name): bool
    {
        return isset($this->constants[$name]);
    }

    /**
     * Read a constant by name.
     *
     * @param string $name Constant name
     * @return \Crustum\Investigator\Analyzed\ConstantResult
     */
    public function getConstant(string $name): ConstantResult
    {
        return $this->constants[$name];
    }

    /**
     * Add a constant.
     *
     * @param \Crustum\Investigator\Analyzed\ConstantResult $constant Constant to add
     * @return void
     */
    public function addConstant(ConstantResult $constant): void
    {
        $this->constants[$constant->name] = $constant;
    }

    /**
     * Read every constant.
     *
     * @return array<string, \Crustum\Investigator\Analyzed\ConstantResult>
     */
    public function constants(): array
    {
        return $this->constants;
    }

    /**
     * Whether an import with the name exists.
     *
     * @param string $name Import alias
     * @return bool
     */
    public function hasUse(string $name): bool
    {
        return isset($this->uses[$name]);
    }

    /**
     * Read an import by alias.
     *
     * @param string $name Import alias
     * @return string|null
     */
    public function getUse(string $name): ?string
    {
        return $this->uses[$name] ?? null;
    }
}
