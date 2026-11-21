<?php
declare(strict_types=1);

namespace Crustum\Investigator\Analysis;

/**
 * A single assignment recorded with the conditions guarding it.
 */
class Assignment
{
    /**
     * @param string $target Assignment target
     * @param mixed $value Assigned value
     * @param int $line Line number
     * @param array<string, mixed> $pathConditions Conditions guarding the assignment
     * @param string|null $valueType Resolved type name, if known
     */
    public function __construct(
        public readonly string $target,
        public readonly mixed $value,
        public readonly int $line,
        public readonly array $pathConditions = [],
        public readonly ?string $valueType = null,
    ) {
    }

    /**
     * Whether the assignment is reachable under the active conditions.
     *
     * An unconditional assignment is always reachable; a conditional one needs
     * every guard to be met with the expected value.
     *
     * @param array<string, mixed> $activeConditions Active conditions
     * @return bool
     */
    public function isReachableWith(array $activeConditions): bool
    {
        if ($this->pathConditions === []) {
            return true;
        }

        foreach ($this->pathConditions as $condition => $expectedValue) {
            if (!isset($activeConditions[$condition])) {
                return false;
            }

            if ($activeConditions[$condition] !== $expectedValue) {
                return false;
            }
        }

        return true;
    }

    /**
     * Describe the guarding conditions for humans.
     *
     * @return string
     */
    public function getPathConditionsString(): string
    {
        if ($this->pathConditions === []) {
            return 'always';
        }

        $conditions = [];
        foreach ($this->pathConditions as $condition => $value) {
            $conditions[] = $condition . ' === ' . var_export($value, true);
        }

        return implode(' && ', $conditions);
    }

    /**
     * Describe the assignment for humans.
     *
     * @return string
     */
    public function __toString(): string
    {
        return sprintf(
            '%s = %s at line %d (when %s)',
            $this->target,
            var_export($this->value, true),
            $this->line,
            $this->getPathConditionsString(),
        );
    }
}
