<?php
declare(strict_types=1);

use Crustum\Investigator\Analyzer\AnalyzedCache;
use Crustum\Investigator\Type\ArrayType;
use Crustum\Investigator\Type\IntType;
use Crustum\Investigator\Type\StringType;
use Crustum\Investigator\Type\UnionType;

uses()->group('integration');

beforeEach(function (): void {
    AnalyzedCache::clear();
});

afterEach(function (): void {
    AnalyzedCache::clear();
});

function matchReturnType(string $body)
{
    $fixture = createPhpFixture('
namespace App\Test;

class MatchSubject
{
    public function target()
    {
        ' . $body . '
    }
}');

    $result = investigatorAnalyzer()->analyze($fixture)->result();

    unlink($fixture);

    return $result->getMethod('target')->returnType();
}

describe('Match resolver', function (): void {
    it('returns the types of the arm bodies', function (): void {
        $type = matchReturnType('
            $value = true;

            return match (true) {
                $value => ["yes"],
                default => [],
            };
        ');

        expect($type)->toBeInstanceOf(ArrayType::class);
    });

    it('includes the default arm type', function (): void {
        $type = matchReturnType('
            return match (true) {
                true => 1,
                default => "fallback",
            };
        ');

        expect($type)->toBeInstanceOf(UnionType::class);
        expect($type->types)->toHaveCount(2);
        expect($type->types[0])->toBeInstanceOf(IntType::class);
        expect($type->types[1])->toBeInstanceOf(StringType::class);
    });

    it('resolves a match with only a default arm', function (): void {
        $type = matchReturnType('return match (true) { default => "fallback" };');

        expect($type)->toBeInstanceOf(StringType::class);
        expect($type->value)->toBe('fallback');
    });

    it('resolves an arm with multiple conditions', function (): void {
        $type = matchReturnType('return match (1) { 1, 2 => "value" };');

        expect($type)->toBeInstanceOf(StringType::class);
        expect($type->value)->toBe('value');
    });
});
