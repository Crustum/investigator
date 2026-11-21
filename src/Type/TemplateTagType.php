<?php
declare(strict_types=1);

namespace Crustum\Investigator\Type;

use Crustum\Investigator\Type\Contract\Type;

/**
 * A resolved template tag type with optional bound, default, and lower bound.
 */
class TemplateTagType extends AbstractType
{
    /**
     * @param string $name Tag name
     * @param \Crustum\Investigator\Type\Contract\Type|null $bound Upper bound
     * @param \Crustum\Investigator\Type\Contract\Type|null $default Default type
     * @param \Crustum\Investigator\Type\Contract\Type|null $lowerBound Lower bound
     * @param string|null $description Tag description
     */
    public function __construct(
        public readonly string $name,
        public readonly ?Type $bound,
        public readonly ?Type $default,
        public readonly ?Type $lowerBound,
        public readonly ?string $description,
    ) {
    }

    /**
     * Read the identifying value of the type.
     *
     * @return string
     */
    public function id(): string
    {
        return $this->name;
    }
}
