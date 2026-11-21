<?php
declare(strict_types=1);

namespace Crustum\Investigator\Type;

use Crustum\Investigator\Type\Contract\MultiType;
use Crustum\Investigator\Type\Contract\Type as TypeContract;

/**
 * A resolved intersection of member types.
 */
class IntersectionType extends AbstractType implements MultiType, TypeContract
{
    /**
     * @param array<array-key, \Crustum\Investigator\Type\Contract\Type> $types Member types
     */
    public function __construct(public readonly array $types = [])
    {
    }

    /**
     * Read the member types.
     *
     * @return array<\Crustum\Investigator\Type\Contract\Type>
     */
    public function getTypes(): array
    {
        return $this->types;
    }

    /**
     * Read the identifying value of the type.
     *
     * @return string
     */
    public function id(): string
    {
        return (string)json_encode($this->types);
    }
}
