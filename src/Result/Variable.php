<?php
declare(strict_types=1);

namespace Crustum\Investigator\Result;

use Crustum\Investigator\Type\Contract\Type as TypeContract;

/**
 * Variable state snapshot at a line.
 */
class Variable extends AbstractResult
{
    /**
     * @param string $name Variable name.
     * @param \Crustum\Investigator\Type\Contract\Type $type Variable type.
     * @param int $lineNumber Line the snapshot was taken at.
     * @param string $scope Scope the variable belongs to.
     * @param \Crustum\Investigator\Result\Variable|null $previousState Previous snapshot.
     */
    public function __construct(
        public string $name,
        public TypeContract $type,
        public int $lineNumber,
        public string $scope = 'method',
        public ?Variable $previousState = null,
    ) {
    }

    /**
     * Find the snapshot visible at the given line.
     *
     * @param int $lineNumber Line number.
     * @return \Crustum\Investigator\Result\Variable|null
     */
    public function getValueAtLine(int $lineNumber): ?Variable
    {
        if ($this->lineNumber <= $lineNumber) {
            return $this;
        }

        return $this->previousState?->getValueAtLine($lineNumber);
    }
}
