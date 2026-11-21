<?php
declare(strict_types=1);

use Crustum\Investigator\Analyzer\AnalyzedCache;
use Crustum\Investigator\Type\IntType;

uses()->group('integration');

beforeEach(function (): void {
    AnalyzedCache::clear();
});

afterEach(function (): void {
    AnalyzedCache::clear();
});

describe('array dim', function (): void {
    it('resolves array dim assignments', function (): void {
        $fixture = createPhpFixture('
namespace App;

class ArrayDimAssignTest
{
    public function test()
    {
        $a = [];
        
        return $a[] = 1;
    }
}
');

        $analyzer = investigatorAnalyzer();
        $result = $analyzer->analyze($fixture)->result();

        $method = $result->getMethod('test');
        $returnType = $method->returnType();

        expect($returnType)->toBeInstanceOf(IntType::class);
        expect($returnType->value)->toBe(1);
    });
});
