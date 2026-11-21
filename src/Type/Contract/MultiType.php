<?php
declare(strict_types=1);

namespace Crustum\Investigator\Type\Contract;

/**
 * A type holding several member types.
 */
interface MultiType
{
    /**
     * Read the member types.
     *
     * @return array<\Crustum\Investigator\Type\Contract\Type>
     */
    public function getTypes(): array;
}
