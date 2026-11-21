<?php
declare(strict_types=1);

namespace Crustum\Investigator\Type;

use Crustum\Investigator\Support\Util;
use Crustum\Investigator\Type\Contract\Type as TypeContract;

/**
 * A resolved class type with optional generics and constructor arguments.
 */
class ClassType extends AbstractType implements TypeContract
{
    /**
     * @var string
     */
    public readonly string $value;

    /**
     * @var array<array-key, mixed>
     */
    protected array $genericTypes = [];

    /**
     * @var array<array-key, mixed>
     */
    protected array $constructorArguments = [];

    /**
     * @param string $value Class name
     */
    public function __construct(string $value)
    {
        $this->value = ltrim($value, '\\');
    }

    /**
     * Record the constructor arguments.
     *
     * @param array<array-key, mixed> $constructorArguments Constructor arguments
     * @return static
     */
    public function setConstructorArguments(array $constructorArguments): self
    {
        $this->constructorArguments = $constructorArguments;

        return $this;
    }

    /**
     * Record the generic types.
     *
     * @param array<array-key, mixed> $genericTypes Generic types
     * @return static
     */
    public function setGenericTypes(array $genericTypes): self
    {
        $this->genericTypes = $genericTypes;

        return $this;
    }

    /**
     * Read the resolved class name.
     *
     * @return string
     */
    public function resolved(): string
    {
        return Util::resolveClass($this->value);
    }

    /**
     * Read the identifying value of the type.
     *
     * @return string
     */
    public function id(): string
    {
        $id = $this->resolved();

        if ($this->genericTypes !== []) {
            $genericIds = array_map(
                fn($type) => $type->id(),
                $this->genericTypes,
            );
            $id .= '<' . implode(',', $genericIds) . '>';
        }

        return $id;
    }

    /**
     * Read the generic types.
     *
     * @return array<array-key, mixed>
     */
    public function genericTypes(): array
    {
        return $this->genericTypes;
    }

    /**
     * Whether this type is more specific than another.
     *
     * A generic class is more specific than the same plain class.
     *
     * @param \Crustum\Investigator\Type\Contract\Type $type Type to compare with
     * @return bool
     */
    public function isMoreSpecificThan(TypeContract $type): bool
    {
        if (!$type instanceof ClassType) {
            return false;
        }

        if ($this->resolved() !== $type->resolved()) {
            return false;
        }

        return $this->genericTypes !== [] && empty($type->genericTypes());
    }
}
