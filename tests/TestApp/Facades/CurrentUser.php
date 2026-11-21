<?php
declare(strict_types=1);

namespace TestApp\Facades;

use TestApp\Model\Entity\User;

/**
 * Static accessor for the current user. CakePHP has no facades; the declared
 * static methods are analyzed directly instead of through a facade root.
 */
class CurrentUser
{
    /**
     * Return the current user entity.
     *
     * @return \TestApp\Model\Entity\User
     */
    public static function user(): User
    {
        return new User();
    }

    /**
     * Placeholder check used by analyzer scenarios.
     *
     * @return string
     */
    protected static function check(): string
    {
        return '';
    }
}
