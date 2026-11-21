<?php
declare(strict_types=1);

namespace Crustum\Investigator\Analyzed;

use Crustum\Investigator\Type\Contract\Type;

/**
 * The analyzed type of a class constant.
 */
class ConstantResult
{
    /**
     * @param string $name Constant name
     * @param \Crustum\Investigator\Type\Contract\Type|null $type Resolved type
     */
    public function __construct(
        public readonly string $name,
        public readonly ?Type $type,
    ) {
    }
}
