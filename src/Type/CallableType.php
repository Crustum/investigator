<?php
declare(strict_types=1);

namespace Crustum\Investigator\Type;

use Crustum\Investigator\Type\Contract\Type as TypeContract;

/**
 * A resolved callable type with parameter and return types.
 */
class CallableType extends AbstractType
{
    /**
     * @var \Crustum\Investigator\Type\Contract\Type
     */
    public readonly TypeContract $returnType;

    /**
     * @param array<array-key, mixed> $parameters Parameter types
     * @param \Crustum\Investigator\Type\Contract\Type|null $returnType Return type
     */
    public function __construct(
        public readonly array $parameters,
        ?TypeContract $returnType = null,
    ) {
        $this->returnType = $returnType ?? Type::mixed();
    }

    /**
     * Whether this type is more specific than another.
     *
     * A callable with more parameters is more specific.
     *
     * @param \Crustum\Investigator\Type\Contract\Type $type Type to compare with
     * @return bool
     */
    public function isMoreSpecificThan(TypeContract $type): bool
    {
        if (!$type instanceof CallableType) {
            return false;
        }

        return count($this->parameters) > count($type->parameters);
    }

    /**
     * Read the identifying value of the type.
     *
     * @return string
     */
    public function id(): string
    {
        return (string)json_encode($this->parameters);
    }
}
