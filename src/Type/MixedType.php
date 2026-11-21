<?php
declare(strict_types=1);

namespace Crustum\Investigator\Type;

/**
 * A resolved mixed type.
 */
class MixedType extends AbstractType
{
    /**
     * Read the identifying value of the type.
     *
     * @return string
     */
    public function id(): string
    {
        return 'mixed';
    }
}
