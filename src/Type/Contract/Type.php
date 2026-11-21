<?php
declare(strict_types=1);

namespace Crustum\Investigator\Type\Contract;

/**
 * The behavior every resolved type provides.
 */
interface Type
{
    /**
     * Whether the type is optional.
     *
     * @return bool
     */
    public function isOptional(): bool;

    /**
     * Whether the type is nullable.
     *
     * @return bool
     */
    public function isNullable(): bool;

    /**
     * Flag the type as required.
     *
     * @param bool $required Whether the type is required
     * @return static
     */
    public function required(bool $required = true): static;

    /**
     * Flag the type as optional.
     *
     * @return static
     */
    public function optional(): static;

    /**
     * Flag the type as nullable.
     *
     * @param bool $nullable Whether the type is nullable
     * @return static
     */
    public function nullable(bool $nullable = true): static;

    /**
     * Whether this type is more specific than another.
     *
     * @param \Crustum\Investigator\Type\Contract\Type $type Type to compare with
     * @return bool
     */
    public function isMoreSpecificThan(Type $type): bool;

    /**
     * Read the identifying value of the type.
     *
     * @return string
     */
    public function id(): string;

    /**
     * Describe the type for humans.
     *
     * @return string
     */
    public function toString(): string;
}
