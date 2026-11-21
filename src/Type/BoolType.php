<?php
declare(strict_types=1);

namespace Crustum\Investigator\Type;

use Crustum\Investigator\Type\Contract\Type as TypeContract;

/**
 * A resolved boolean type with an optional value.
 */
class BoolType extends AbstractType implements TypeContract
{
    /**
     * @param bool|null $value Boolean value
     */
    public function __construct(public readonly ?bool $value = null)
    {
    }

    /**
     * Read the identifying value of the type.
     *
     * @return string
     */
    public function id(): string
    {
        if ($this->value === null) {
            return 'bool';
        }

        return $this->value ? 'true' : 'false';
    }
}
