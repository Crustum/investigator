<?php
declare(strict_types=1);

namespace Crustum\Investigator\Type\Contract;

/**
 * A type that collapses into a simpler type.
 */
interface CollapsibleType
{
    /**
     * Collapse the type.
     *
     * @return \Crustum\Investigator\Type\Contract\Type
     */
    public function collapse(): Type;
}
