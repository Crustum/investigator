<?php
declare(strict_types=1);

namespace Crustum\Investigator\Type;

use Crustum\Investigator\Type\Contract\Type as TypeContract;

/**
 * A resolved never type.
 */
class NeverType extends AbstractType implements TypeContract
{
    /**
     * Read the identifying value of the type.
     *
     * @return string
     */
    public function id(): string
    {
        return 'never';
    }
}
