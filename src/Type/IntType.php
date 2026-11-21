<?php
declare(strict_types=1);

namespace Crustum\Investigator\Type;

/**
 * A resolved integer type with an optional value.
 */
class IntType extends NumberType
{
    /**
     * @param int|null $value Integer value
     */
    public function __construct(public readonly ?int $value = null)
    {
    }

    /**
     * Read the identifying value of the type.
     *
     * @return string
     */
    public function id(): string
    {
        return $this->value === null ? 'int' : (string)$this->value;
    }
}
