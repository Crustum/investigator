<?php
declare(strict_types=1);

use Crustum\Investigator\Analyzed\ClassLikeResult;
use Crustum\Investigator\Analyzer\AnalyzedCache;
use TestApp\Enum\Status;
use TestApp\Model\Table\StatusesTable;

uses()->group('unit');

beforeEach(function (): void {
    AnalyzedCache::clear();
});

afterEach(function (): void {
    AnalyzedCache::clear();
});

describe('table validation', function (): void {
    it('records validationDefault DSL rules', function (): void {
        $fixture = createPhpFixture('
namespace App\\Test;

use Cake\\ORM\\Table;
use Cake\\Validation\\Validator;

class ArticlesTable extends Table
{
    public function validationDefault(Validator $validator): Validator
    {
        $validator->scalar("title")->requirePresence("title", "create")->notEmptyString("title");
        $validator->add("email", "valid", ["rule" => "email"]);
        return $validator;
    }
}');
        $result = investigatorAnalyzer()->analyze($fixture)->result();
        expect($result)->toBeInstanceOf(ClassLikeResult::class);
        $method = $result->getMethod('validationDefault');
        expect($method->validationRules())->toHaveKey('title');
        expect($method->validationRules())->toHaveKey('email');
        unlink($fixture);
    });

    it('names add() rules after their rule argument with inList values', function (): void {
        $fixture = createPhpFixture('
namespace App\\Test;

use Cake\\ORM\\Table;
use Cake\\Validation\\Validator;

class RolesTable extends Table
{
    public function validationDefault(Validator $validator): Validator
    {
        $validator->requirePresence("role")->add("role", "inList", ["rule" => ["inList", ["admin", "user"]]]);
        $validator->add("name", "maxLength", ["rule" => ["maxLength", 255]]);
        return $validator;
    }
}');
        $result = investigatorAnalyzer()->analyze($fixture)->result();
        $method = $result->getMethod('validationDefault');
        expect($method->validationRules()['role'])->toContain(['InList', ['admin', 'user']]);
        expect($method->validationRules()['name'])->toContain(['MaxLength', []]);
        unlink($fixture);
    });

    it('reads inList values off enum case value fetches', function (): void {
        $fixture = createPhpFixture('
namespace App\\Test;

use Cake\\ORM\\Table;
use Cake\\Validation\\Validator;
use TestApp\\Enum\\Status;

class PostsTable extends Table
{
    public function validationDefault(Validator $validator): Validator
    {
        $validator->add("status", "inList", ["rule" => ["inList", [Status::Draft->value, Status::Published->value]]]);
        return $validator;
    }
}');
        $result = investigatorAnalyzer()->analyze($fixture)->result();
        $method = $result->getMethod('validationDefault');
        expect($method->validationRules()['status'])->toContain(['InList', ['draft', 'published']]);
        unlink($fixture);
    });

    it('reads inList values off array_column over enum cases', function (): void {
        $fixture = createPhpFixture('
namespace App\\Test;

use Cake\\ORM\\Table;
use Cake\\Validation\\Validator;
use TestApp\\Enum\\Status;

class PostsTable extends Table
{
    public function validationDefault(Validator $validator): Validator
    {
        $validator->add("status", "inList", ["rule" => ["inList", array_column(Status::cases(), "value")]]);
        return $validator;
    }
}');
        $result = investigatorAnalyzer()->analyze($fixture)->result();
        $method = $result->getMethod('validationDefault');
        expect($method->validationRules()['status'])->toContain(['InList', ['draft', 'published', 'archived']]);
        unlink($fixture);
    });

    it('leaves inList values unknown for unresolvable entries', function (): void {
        $fixture = createPhpFixture('
namespace App\\Test;

use Cake\\ORM\\Table;
use Cake\\Validation\\Validator;

class PostsTable extends Table
{
    public function validationDefault(Validator $validator): Validator
    {
        $validator->add("status", "inList", ["rule" => ["inList", [self::STATUS]]]);
        return $validator;
    }
}');
        $result = investigatorAnalyzer()->analyze($fixture)->result();
        $method = $result->getMethod('validationDefault');
        expect($method->validationRules()['status'])->toContain(['InList', []]);
        unlink($fixture);
    });

    it('reads enum validation rules off a table', function (): void {
        $result = investigatorAnalyzer()->analyzeClass(StatusesTable::class)->result();
        expect($result)->toBeInstanceOf(ClassLikeResult::class);
        $rules = $result->getMethod('validationDefault')->validationRules();
        expect($rules['role'])->toContain(['InList', ['admin', 'user']]);
        expect($rules['status_case'])->toContain(['InList', ['draft', 'published']]);
        expect($rules['status_all'])->toContain(['InList', ['draft', 'published', 'archived']]);
        expect($rules['status_enum'])->toContain(['Enum', [Status::class]]);
    });
});
