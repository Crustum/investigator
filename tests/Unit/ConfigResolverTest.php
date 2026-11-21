<?php
declare(strict_types=1);

use Crustum\Investigator\Analyzer\AnalyzedCache;
use Crustum\Investigator\Type\MixedType;

beforeEach(function (): void {
    AnalyzedCache::clear();
});

afterEach(function (): void {
    AnalyzedCache::clear();
});

it('resolves Configure::read() with a string key to mixed', function (): void {
    $fixture = createPhpFixture('
namespace App;

use Cake\\Core\\Configure;

class Test
{
    public function test()
    {
        return Configure::read("App.name");
    }
}');

    $result = investigatorAnalyzer()->analyze($fixture)->result();
    $returnType = $result->getMethod('test')->returnType();

    expect($returnType)->toBeInstanceOf(MixedType::class);

    unlink($fixture);
});
