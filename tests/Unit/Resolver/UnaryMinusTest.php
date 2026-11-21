<?php
declare(strict_types=1);

use Crustum\Investigator\Analyzer\AnalyzedCache;
use Crustum\Investigator\Debug\Debug;
use Crustum\Investigator\Type\ArrayType;
use Crustum\Investigator\Type\FloatType;
use Crustum\Investigator\Type\IntType;
use Crustum\Investigator\Type\UnionType;

uses()->group('integration');

beforeEach(function (): void {
    AnalyzedCache::clear();
    Debug::$throw = true;
});

afterEach(function (): void {
    AnalyzedCache::clear();
    Debug::$throw = false;
});

function unaryMinusReturnType(string $expression)
{
    $fixture = createPhpFixture("
namespace App;

class UnaryMinusSubject
{
    public function test()
    {
        {$expression}
    }
}
");

    return investigatorAnalyzer()
        ->analyze($fixture)
        ->result()
        ->getMethod('test')
        ->returnType();
}

it('negates an integer', function (): void {
    $returnType = unaryMinusReturnType('$x = 5; return -$x;');

    expect($returnType)->toBeInstanceOf(IntType::class);
    expect($returnType->value)->toBe(-5);
});

it('negates a float', function (): void {
    $returnType = unaryMinusReturnType('$x = 1.5; return -$x;');

    expect($returnType)->toBeInstanceOf(FloatType::class);
    expect($returnType->value)->toBe(-1.5);
});

it('negates the numeric members of a union and leaves the rest alone', function (): void {
    $returnType = unaryMinusReturnType('$x = rand(0, 1) ? [1, 2] : 5; return -$x;');

    expect($returnType)->toBeInstanceOf(UnionType::class);
    expect($returnType->types)->toHaveCount(2);
    expect($returnType->types[0])->toBeInstanceOf(ArrayType::class);
    expect($returnType->types[1])->toBeInstanceOf(IntType::class);
    expect($returnType->types[1]->value)->toBe(-5);
});
