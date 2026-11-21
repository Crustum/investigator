<?php
declare(strict_types=1);

namespace Crustum\Investigator\Type;

use Crustum\Investigator\Type\Contract\Type as TypeContract;

/**
 * A resolved array shape type of key and item types.
 */
class ArrayShapeType extends AbstractType implements TypeContract
{
    /**
     * @param \Crustum\Investigator\Type\Contract\Type $keyType Key type
     * @param \Crustum\Investigator\Type\Contract\Type $valueType Item type
     */
    public function __construct(
        public readonly TypeContract $keyType,
        public readonly TypeContract $valueType,
    ) {
    }

    /**
     * Read the identifying value of the type.
     *
     * @return string
     */
    public function id(): string
    {
        return $this->keyType->id() . ':' . $this->valueType->id();
    }

    /**
     * Whether this type is more specific than another.
     *
     * A shape is more specific than an empty array.
     *
     * @param \Crustum\Investigator\Type\Contract\Type $type Type to compare with
     * @return bool
     */
    public function isMoreSpecificThan(TypeContract $type): bool
    {
        if (!$type instanceof ArrayType) {
            return false;
        }

        return count($type->value) === 0;
    }
}
