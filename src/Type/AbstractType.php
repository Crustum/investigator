<?php
declare(strict_types=1);

namespace Crustum\Investigator\Type;

use Crustum\Investigator\Type\Contract\Type as TypeContract;

/**
 * Shared behavior for resolved types.
 */
abstract class AbstractType implements TypeContract
{
    /**
     * @var bool
     */
    public bool $nullable = false;

    /**
     * @var bool
     */
    public bool $required = true;

    /**
     * Read the identifying value of the type.
     *
     * @return string
     */
    abstract public function id(): string;

    /**
     * Flag the type as nullable.
     *
     * @param bool $nullable Whether the type is nullable
     * @return static
     */
    public function nullable(bool $nullable = true): static
    {
        $this->nullable = $nullable;

        return $this;
    }

    /**
     * Whether this type is more specific than another.
     *
     * @param \Crustum\Investigator\Type\Contract\Type $type Type to compare with
     * @return bool
     */
    public function isMoreSpecificThan(TypeContract $type): bool
    {
        return false;
    }

    /**
     * Flag the type as required.
     *
     * @param bool $required Whether the type is required
     * @return static
     */
    public function required(bool $required = true): static
    {
        $this->required = $required;

        return $this;
    }

    /**
     * Flag the type as optional.
     *
     * @param bool $optional Whether the type is optional
     * @return static
     */
    public function optional(bool $optional = true): static
    {
        $this->required = !$optional;

        return $this;
    }

    /**
     * Whether the type is optional.
     *
     * @return bool
     */
    public function isOptional(): bool
    {
        return !$this->required;
    }

    /**
     * Whether the type is nullable.
     *
     * @return bool
     */
    public function isNullable(): bool
    {
        return $this->nullable;
    }

    /**
     * Describe the type for humans.
     *
     * @return string
     */
    public function toString(): string
    {
        return static::class . ':' . $this->id();
    }
}
