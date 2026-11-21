<?php
declare(strict_types=1);

/**
 * Test database schema for Crustum/Investigator.
 *
 * Loaded once by the Cake TestSuite SchemaLoader for every suite run.
 * Tables mirror the TestApp model layer: entities expose columns as model
 * attributes, tables expose associations as model relations.
 *
 * @return array<string, mixed>
 */
return [
    'users' => [
        'columns' => [
            'id' => ['type' => 'integer', 'autoIncrement' => true, 'null' => false],
            'name' => ['type' => 'string', 'length' => 255, 'null' => true],
            'email' => ['type' => 'string', 'length' => 255, 'null' => true],
            'password' => ['type' => 'string', 'length' => 255, 'null' => true],
        ],
        'constraints' => [
            'primary' => ['type' => 'primary', 'columns' => ['id']],
        ],
    ],
    'posts' => [
        'columns' => [
            'id' => ['type' => 'integer', 'autoIncrement' => true, 'null' => false],
            'user_id' => ['type' => 'integer', 'null' => true],
            'title' => ['type' => 'string', 'length' => 255, 'null' => true],
            'body' => ['type' => 'text', 'null' => true],
        ],
        'constraints' => [
            'primary' => ['type' => 'primary', 'columns' => ['id']],
        ],
    ],
    'notes' => [
        'columns' => [
            'id' => ['type' => 'integer', 'autoIncrement' => true, 'null' => false],
            'title' => ['type' => 'string', 'length' => 255, 'null' => true],
        ],
        'constraints' => [
            'primary' => ['type' => 'primary', 'columns' => ['id']],
        ],
    ],
    'annotations' => [
        'columns' => [
            'id' => ['type' => 'integer', 'autoIncrement' => true, 'null' => false],
            'languages' => ['type' => 'json', 'null' => true],
            'scores' => ['type' => 'json', 'null' => true],
            'meta' => ['type' => 'json', 'null' => true],
        ],
        'constraints' => [
            'primary' => ['type' => 'primary', 'columns' => ['id']],
        ],
    ],
];
