<?php
declare(strict_types=1);

namespace TestApp\Model\Table;

use Cake\ORM\Table;

/**
 * Posts table carrying the author association.
 */
class PostsTable extends Table
{
    /**
     * @return void
     */
    public function initialize(array $config): void
    {
        $this->belongsTo('Users');
    }
}
