<?php
declare(strict_types=1);

use Crustum\Investigator\Analyzer\AnalyzedCache;
use Crustum\Investigator\Debug\Debug;
use Crustum\Investigator\Type\IntType;

uses()->group('integration');

beforeEach(function (): void {
    AnalyzedCache::clear();
    Debug::$throw = true;
});

afterEach(function (): void {
    AnalyzedCache::clear();
    Debug::$throw = false;
});

it('resolves a global statement without erroring', function (): void {
    $fixture = createPhpFixture('
namespace App;

class GlobalStatement
{
    public function test()
    {
        global $config;

        return $config;
    }
}
');

    $returnType = investigatorAnalyzer()
        ->analyze($fixture)
        ->result()
        ->getMethod('test')
        ->returnType();

    expect($returnType)->not->toBeNull();
});

it('pulls a global variable type down from an enclosing scope', function (): void {
    $fixture = createPhpFixture('
namespace App;

$counter = 5;

class GlobalFromOuterScope
{
    public function test()
    {
        global $counter;

        return $counter;
    }
}
');

    $returnType = investigatorAnalyzer()
        ->analyze($fixture)
        ->result()
        ->getMethod('test')
        ->returnType();

    expect($returnType)->toBeInstanceOf(IntType::class);
    expect($returnType->value)->toBe(5);
});
