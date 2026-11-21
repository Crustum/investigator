<?php
declare(strict_types=1);

namespace Crustum\Investigator\Trait;

use Crustum\Investigator\Analyzed\IgnoreMarker;

/**
 * Attaches an optional ignore marker to an analyzed result.
 */
trait HasIgnoreMarkerTrait
{
    /**
     * Declared rather than promoted by the classes using this, so that
     * unserializing a result written before the marker existed falls back to
     * the default instead of leaving a typed property uninitialized.
     *
     * @var \Crustum\Investigator\Analyzed\IgnoreMarker|null
     */
    protected ?IgnoreMarker $ignore = null;

    /**
     * Flag the declaration as ignored, optionally with a marker.
     *
     * @param \Crustum\Investigator\Analyzed\IgnoreMarker|null $marker Marker to attach
     * @return void
     */
    public function flagAsIgnored(?IgnoreMarker $marker = null): void
    {
        $this->ignore = $marker ?? new IgnoreMarker();
    }

    /**
     * Read the attached ignore marker, if any.
     *
     * @return \Crustum\Investigator\Analyzed\IgnoreMarker|null
     */
    public function ignoreMarker(): ?IgnoreMarker
    {
        return $this->ignore;
    }

    /**
     * Whether this should be left out as things stand.
     *
     * A marker carrying a condition is answered here, when it is read, rather
     * than when the file it came from was analyzed.
     *
     * @return bool
     */
    public function isIgnored(): bool
    {
        return $this->ignore?->hides() ?? false;
    }
}
