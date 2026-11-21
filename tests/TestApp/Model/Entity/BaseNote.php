<?php
declare(strict_types=1);

namespace TestApp\Model\Entity;

use Cake\ORM\Entity;
use TestApp\Attributes\Ignore;

/**
 * Base note entity carrying inherited virtual fields.
 */
abstract class BaseNote extends Entity
{
    /**
     * Public virtual field defined on the parent class.
     *
     * @return string
     */
    protected function _getParentPublic(): string
    {
        return 'public';
    }

    /**
     * Ignored virtual field defined on the parent class.
     *
     * @return string
     */
    #[Ignore]
    protected function _getParentSecret(): string
    {
        return 'secret';
    }
}
