<?php
declare(strict_types=1);

namespace Crustum\Investigator\Type\Entity;

use Crustum\Investigator\Type\ClassType;
use Crustum\Investigator\Type\Contract\Type as TypeContract;

/**
 * The analyzed type of a JSON:API resource response.
 */
class JsonApiResourceResponse extends ClassType
{
    /**
     * @param string $resourceClass Resource class name
     * @param \Crustum\Investigator\Type\Contract\Type|null $attributes Attributes type
     * @param \Crustum\Investigator\Type\Contract\Type|null $relationships Relationships type
     * @param \Crustum\Investigator\Type\Contract\Type|null $links Links type
     * @param \Crustum\Investigator\Type\Contract\Type|null $meta Meta type
     * @param bool $isCollection Whether the response holds a collection
     * @param \Crustum\Investigator\Type\Contract\Type|null $additional Additional type
     */
    public function __construct(
        public readonly string $resourceClass,
        public readonly ?TypeContract $attributes = null,
        public readonly ?TypeContract $relationships = null,
        public readonly ?TypeContract $links = null,
        public readonly ?TypeContract $meta = null,
        public readonly bool $isCollection = false,
        public readonly ?TypeContract $additional = null,
    ) {
        parent::__construct($resourceClass);
    }

    /**
     * Read the identifying value of the type.
     *
     * @return string
     */
    public function id(): string
    {
        $id = 'jsonapi:' . $this->resourceClass;

        if ($this->attributes instanceof TypeContract) {
            $id .= '::attrs:' . $this->attributes->id();
        }

        return $this->isCollection ? $id . '[]' : $id;
    }
}
