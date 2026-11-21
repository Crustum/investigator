<?php
declare(strict_types=1);

namespace TestApp\Model\Concerns;

use TestApp\Attributes\ConditionalIgnore;
use TestApp\Attributes\Ignore;

/**
 * Shared virtual fields for note entities.
 */
trait HasNotesTrait
{
    /**
     * Public virtual field shared through the trait.
     *
     * @return string
     */
    protected function _getTraitPublic(): string
    {
        return 'public';
    }

    /**
     * Ignored virtual field shared through the trait.
     *
     * @return string
     */
    #[Ignore]
    protected function _getTraitSecret(): string
    {
        return 'secret';
    }

    /**
     * Conditionally ignored virtual field shared through the trait.
     *
     * @return string
     */
    #[ConditionalIgnore(unless: 'features.notes')]
    protected function _getTraitConditional(): string
    {
        return 'conditional';
    }
}
