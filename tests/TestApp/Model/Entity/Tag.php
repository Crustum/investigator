<?php
declare(strict_types=1);

namespace TestApp\Model\Entity;

use Cake\ORM\Entity;

/**
 * Tag entity.
 */
class Tag extends Entity
{
    /**
     * Tag label.
     *
     * @var string|null
     */
    public ?string $label = null;
}
