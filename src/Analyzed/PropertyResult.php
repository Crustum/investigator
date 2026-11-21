<?php
declare(strict_types=1);

namespace Crustum\Investigator\Analyzed;

use Crustum\Investigator\Trait\HasIgnoreMarkerTrait;
use Crustum\Investigator\Type\Contract\Type;

/**
 * The analyzed type and visibility of a property.
 */
class PropertyResult
{
    use HasIgnoreMarkerTrait;

    /**
     * @param string $name Property name
     * @param \Crustum\Investigator\Type\Contract\Type|null $type Resolved type
     * @param string $visibility Declared visibility
     * @param bool $fromDocBlock Whether the type came from a doc block
     * @param bool $modelAttribute Whether the property is an ORM attribute
     * @param bool $modelRelation Whether the property is an ORM relation
     * @param bool $readOnly Whether the property is read-only
     * @param bool $writeOnly Whether the property is write-only
     * @param \Crustum\Investigator\Analyzed\IgnoreMarker|null $ignore Marker to attach
     */
    public function __construct(
        public readonly string $name,
        public readonly ?Type $type,
        public readonly string $visibility = 'public',
        public readonly bool $fromDocBlock = false,
        public readonly bool $modelAttribute = false,
        public readonly bool $modelRelation = false,
        public readonly bool $readOnly = false,
        public readonly bool $writeOnly = false,
        ?IgnoreMarker $ignore = null,
    ) {
        $this->ignore = $ignore;
    }
}
