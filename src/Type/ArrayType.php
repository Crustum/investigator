<?php
declare(strict_types=1);

namespace Crustum\Investigator\Type;

use Crustum\Investigator\Type\Contract\Type as TypeContract;

/**
 * A resolved array type holding its values.
 */
class ArrayType extends AbstractType implements TypeContract
{
    /**
     * @param array<array-key, mixed> $value Array values
     */
    public function __construct(public readonly array $value)
    {
    }

    /**
     * Read the value keys.
     *
     * @return list<array-key>
     */
    public function keys(): array
    {
        return array_keys($this->value);
    }

    /**
     * Read the union of the value key types.
     *
     * @return \Crustum\Investigator\Type\Contract\Type
     */
    public function keyType(): TypeContract
    {
        $types = array_keys($this->value);

        if (count($types) === 0) {
            return Type::union(Type::string(), Type::int());
        }

        return Type::union(...array_map(Type::from(...), $types));
    }

    /**
     * Read the union of the value types.
     *
     * @return \Crustum\Investigator\Type\Contract\Type
     */
    public function valueType(): TypeContract
    {
        $types = array_values($this->value);

        if (count($types) === 0) {
            return Type::mixed();
        }

        return Type::union(...$types);
    }

    /**
     * Whether this type is more specific than another.
     *
     * A filled array is more specific than a shape or an empty array.
     *
     * @param \Crustum\Investigator\Type\Contract\Type $type Type to compare with
     * @return bool
     */
    public function isMoreSpecificThan(TypeContract $type): bool
    {
        if ($type instanceof ArrayShapeType && $this->value !== []) {
            return true;
        }

        return $type instanceof ArrayType && $type->value === [] && $this->value !== [];
    }

    /**
     * Whether the values form a list.
     *
     * @return bool
     */
    public function isList(): bool
    {
        return array_is_list($this->value);
    }

    /**
     * Read the identifying value of the type.
     *
     * @return string
     */
    public function id(): string
    {
        return (string)json_encode($this->value);
    }
}
