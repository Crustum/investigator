<?php
declare(strict_types=1);

use Crustum\Investigator\Analyzer\AnalyzedCache;
use Crustum\Investigator\Type\IntType;
use Crustum\Investigator\Type\UnionType;

uses()->group('integration');

beforeEach(function (): void {
    AnalyzedCache::clear();
});

afterEach(function (): void {
    AnalyzedCache::clear();
});

it('does not narrow a variable to the type a condition ruled out', function (): void {
    $fixture = createPhpFixture('
namespace App\Test;

class NarrowingSubject
{
    public function target(bool $flag)
    {
        $value = "hi";

        if (! is_int($value) && $flag) {
            return $value;
        }

        return 1.5;
    }
}');

    $type = investigatorAnalyzer()->analyze($fixture)->result()->getMethod('target')->returnType();

    unlink($fixture);

    $types = $type instanceof UnionType ? $type->types : [$type];

    expect($types)->each->not->toBeInstanceOf(IntType::class);
});
