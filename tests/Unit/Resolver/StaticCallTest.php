<?php
declare(strict_types=1);

use Cake\Datasource\ResultSetInterface;
use Crustum\Investigator\Analyzer\AnalyzedCache;
use Crustum\Investigator\Type\ClassType;
use Crustum\Investigator\Type\IntType;

uses()->group('integration');

beforeEach(function (): void {
    AnalyzedCache::clear();
});

afterEach(function (): void {
    AnalyzedCache::clear();
});

describe('StaticCall resolver', function (): void {
    it('resolves Table::find()->count() to int', function (): void {
        $fixture = createPhpFixture('
namespace App\\Test;

use Cake\\ORM\\TableRegistry;

class UserController
{
    public function index()
    {
        $table = TableRegistry::getTableLocator()->get(\'Users\');
        $count = $table->find()->count();

        return $count;
    }
}');

        $result = investigatorAnalyzer()->analyze($fixture)->result();
        $returnType = $result->getMethod('index')->returnType();

        expect($returnType)->toBeInstanceOf(IntType::class);

        unlink($fixture);
    });

    it('resolves Table::find()->all() to a result set', function (): void {
        $fixture = createPhpFixture('
namespace App\\Test;

use Cake\\ORM\\TableRegistry;

class PostController
{
    public function index()
    {
        $table = TableRegistry::getTableLocator()->get(\'Posts\');

        return $table->find()->all();
    }
}');

        $result = investigatorAnalyzer()->analyze($fixture)->result();
        $returnType = $result->getMethod('index')->returnType();

        expect($returnType)->toBeInstanceOf(ClassType::class);
        expect($returnType->value)->toBe(ResultSetInterface::class);

        unlink($fixture);
    });
});
