<?php
declare(strict_types=1);

namespace Crustum\Investigator\Type;

use Crustum\Investigator\Type\Contract\Type as TypeContract;

/**
 * A resolved number type.
 */
class NumberType extends AbstractType implements TypeContract
{
    /**
     * Read the identifying value of the type.
     *
     * @return string
     */
    public function id(): string
    {
        return 'number';
    }
}
