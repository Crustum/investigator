<?php
declare(strict_types=1);

namespace Crustum\Investigator\Type;

use Crustum\Investigator\Type\Contract\Type as TypeContract;

/**
 * A resolved null type.
 */
class NullType extends AbstractType implements TypeContract
{
    /**
     * @var bool
     */
    public bool $nullable = true;

    /**
     * Read the identifying value of the type.
     *
     * @return string
     */
    public function id(): string
    {
        return 'null';
    }
}
