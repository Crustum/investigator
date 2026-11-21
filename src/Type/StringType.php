<?php
declare(strict_types=1);

namespace Crustum\Investigator\Type;

use Crustum\Investigator\Type\Contract\Type as TypeContract;

/**
 * A resolved string type with an optional value.
 */
class StringType extends AbstractType implements TypeContract
{
    /**
     * @param string|null $value String value
     */
    public function __construct(public readonly ?string $value = null)
    {
    }

    /**
     * Read the identifying value of the type.
     *
     * @return string
     */
    public function id(): string
    {
        return $this->value ?? 'string';
    }

    /**
     * Whether this type is more specific than another.
     *
     * A valued string is more specific than a plain string.
     *
     * @param \Crustum\Investigator\Type\Contract\Type $type Type to compare with
     * @return bool
     */
    public function isMoreSpecificThan(TypeContract $type): bool
    {
        if (!$type instanceof StringType) {
            return false;
        }

        return $type->value === null;
    }
}
