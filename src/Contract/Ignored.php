<?php
declare(strict_types=1);

namespace Crustum\Investigator\Contract;

/**
 * Marks an attribute class as meaning "leave this out of generated output".
 *
 * Consumers ship their own attribute implementing this, so users write a name
 * from the package they installed while the investigator stays free of any one
 * consumer's vocabulary.
 */
interface Ignored
{
}
