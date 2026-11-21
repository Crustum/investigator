<?php
declare(strict_types=1);

namespace TestApp\Model\Table;

use Cake\ORM\Table;
use Cake\Validation\Validator;
use TestApp\Enum\Status;

/**
 * Statuses table carrying enum-backed validation rules.
 */
class StatusesTable extends Table
{
    /**
     * Validation rules.
     *
     * @param \Cake\Validation\Validator $validator Validator
     * @return \Cake\Validation\Validator
     */
    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->requirePresence('role')
            ->add('role', 'inList', ['rule' => ['inList', ['admin', 'user']]]);

        $validator
            ->add('status_case', 'inList', ['rule' => ['inList', [Status::Draft->value, Status::Published->value]]]);

        $validator
            ->add('status_all', 'inList', ['rule' => ['inList', array_column(Status::cases(), 'value')]]);

        $validator
            ->requirePresence('status_enum')
            ->add('status_enum', 'enum', ['rule' => ['enum', Status::class]]);

        return $validator;
    }
}
