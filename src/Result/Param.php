<?php
declare(strict_types=1);

namespace Crustum\Investigator\Result;

use Crustum\Investigator\Type\Contract\Type as TypeContract;

/**
 * Method parameter declaration snapshot.
 */
class Param extends AbstractResult
{
    /**
     * @param string $name Parameter name.
     * @param \Crustum\Investigator\Type\Contract\Type|null $type Parameter type.
     * @param bool $isVariadic Whether the parameter is variadic.
     * @param bool $isReference Whether the parameter is passed by reference.
     */
    public function __construct(
        public string $name,
        public ?TypeContract $type,
        public bool $isVariadic,
        public bool $isReference,
    ) {
    }
}
