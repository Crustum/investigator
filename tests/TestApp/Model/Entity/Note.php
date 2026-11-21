<?php
declare(strict_types=1);

namespace TestApp\Model\Entity;

use TestApp\Model\Concerns\HasNotesTrait;

/**
 * Note entity combining parent and trait virtual fields.
 */
class Note extends BaseNote
{
    use HasNotesTrait;

    /**
     * Virtual fields exposed by the entity.
     *
     * @var list<string>
     */
    protected array $_virtual = [
        'parent_public',
        'parent_secret',
        'trait_public',
        'trait_secret',
        'trait_conditional',
    ];
}
