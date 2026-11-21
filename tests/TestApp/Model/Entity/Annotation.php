<?php
declare(strict_types=1);

namespace TestApp\Model\Entity;

use Cake\ORM\Entity;

/**
 * Annotation entity with documented array shapes.
 *
 * @property list<string> $languages
 * @property array<string, int> $scores
 */
class Annotation extends Entity
{
    /**
     * Fields that can be mass assigned.
     *
     * @var array<string, bool>
     */
    protected array $_accessible = [
        'languages' => true,
        'scores' => true,
        'meta' => true,
    ];
}
