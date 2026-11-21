<?php
declare(strict_types=1);

/**
 * Investigator Plugin Configuration
 *
 * Host applications copy settings into `config/investigator.php` and load via
 * `Configure::load('investigator')`. Keys are read as `Configure::read('Investigator.*')`.
 *
 * The `userEntity` key names the entity class read as the request user type
 * when analysis reaches the authenticated user. It replaces guard-provider
 * introspection, which has no CakePHP equivalent.
 */
return [
    'Investigator' => [
        'userEntity' => null,
    ],
];
