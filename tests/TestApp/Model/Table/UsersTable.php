<?php
declare(strict_types=1);

namespace TestApp\Model\Table;

use Cake\ORM\Table;

/**
 * Users table carrying the posts association.
 */
class UsersTable extends Table
{
    /**
     * @return void
     */
    public function initialize(array $config): void
    {
        $this->hasMany('Posts');
    }
}
