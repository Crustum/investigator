<?php
declare(strict_types=1);

namespace Crustum\Investigator\Type;

/**
 * A resolved object type.
 */
class ObjectType extends AbstractType
{
    /**
     * Read the identifying value of the type.
     *
     * @return string
     */
    public function id(): string
    {
        return 'object';
    }
}
