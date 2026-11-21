<?php
declare(strict_types=1);

namespace Crustum\Investigator\Type;

/**
 * A resolved float type with an optional value.
 */
class FloatType extends NumberType
{
    /**
     * @param float|null $value Float value
     */
    public function __construct(public readonly ?float $value = null)
    {
    }

    /**
     * Read the identifying value of the type.
     *
     * @return string
     */
    public function id(): string
    {
        return $this->value === null ? 'float' : (string)$this->value;
    }
}
