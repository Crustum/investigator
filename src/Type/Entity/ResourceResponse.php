<?php
declare(strict_types=1);

namespace Crustum\Investigator\Type\Entity;

use Crustum\Investigator\Type\ClassType;
use Crustum\Investigator\Type\Contract\Type as TypeContract;
use Crustum\Investigator\Type\Type;

/**
 * The analyzed type of an API resource response.
 */
class ResourceResponse extends ClassType
{
    /**
     * @param string $resourceClass Resource class name
     * @param \Crustum\Investigator\Type\Contract\Type $data Data type
     * @param bool $isCollection Whether data describes each element rather than the complete payload
     * @param string|null $wrap Response wrapper key
     * @param \Crustum\Investigator\Type\Contract\Type|null $additional Additional type
     * @param string|null $responseClass Response class name
     * @param bool $preserveKeys Whether collection keys are preserved
     */
    public function __construct(
        public readonly string $resourceClass,
        public readonly TypeContract $data,
        public readonly bool $isCollection = false,
        public readonly ?string $wrap = 'data',
        public readonly ?TypeContract $additional = null,
        ?string $responseClass = null,
        public readonly bool $preserveKeys = false,
    ) {
        parent::__construct($responseClass ?? $resourceClass);
    }

    /**
     * Read the resolved data before response wrapping and additional fields.
     *
     * @return \Crustum\Investigator\Type\Contract\Type
     */
    public function payload(): TypeContract
    {
        return $this->isCollection
            ? Type::arrayShape($this->preserveKeys ? Type::union(Type::int(), Type::string()) : Type::int(), $this->data)
            : clone $this->data;
    }

    /**
     * Read the identifying value of the type.
     *
     * @return string
     */
    public function id(): string
    {
        $id = $this->resourceClass . '::' . $this->data->id();

        return $this->isCollection ? $id . '[]' : $id;
    }

    /**
     * Whether this type is more specific than another.
     *
     * A resource response is more specific than the plain response class.
     *
     * @param \Crustum\Investigator\Type\Contract\Type $type Type to compare with
     * @return bool
     */
    public function isMoreSpecificThan(TypeContract $type): bool
    {
        return $type::class === ClassType::class
            && $this->resolved() === $type->resolved();
    }
}
