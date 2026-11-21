<?php
declare(strict_types=1);

namespace TestApp\Model\Table;

use Cake\Database\Schema\TableSchema;
use Cake\ORM\Table;

/**
 * Annotations table with explicit JSON column declarations.
 *
 * SQLite reflects JSON columns back as text, so the analysis fixture states
 * the JSON shape explicitly — the same shape MySQL reflection would report.
 */
class AnnotationsTable extends Table
{
    /**
     * @param array<string, mixed> $config Configuration.
     * @return void
     */
    public function initialize(array $config): void
    {
        $this->setSchema(new TableSchema('annotations', [
            'id' => ['type' => 'integer'],
            'languages' => ['type' => 'json'],
            'scores' => ['type' => 'json'],
            'meta' => ['type' => 'json', 'null' => true],
        ]));
    }
}
