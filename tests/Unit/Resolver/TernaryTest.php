<?php
declare(strict_types=1);

use Crustum\Investigator\Analyzer\AnalyzedCache;
use Crustum\Investigator\Type\ArrayType;
use Crustum\Investigator\Type\BoolType;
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

function ternaryReturnType(string $body)
{
    $fixture = createPhpFixture('
namespace App\\Test;

class TernarySubject
{
    public function target(string $input)
    {
        ' . $body . '
    }
}');

    $result = investigatorAnalyzer()->analyze($fixture)->result();

    unlink($fixture);

    return $result->getMethod('target')->returnType();
}

describe('Ternary resolver', function (): void {
    it('returns the types of the branches, not of the compared value', function (): void {
        $type = ternaryReturnType("return \$input === 'request' ? 1 : 2;");

        $types = $type instanceof UnionType ? $type->types : [$type];

        foreach ($types as $inner) {
            expect($inner)->toBeInstanceOf(IntType::class);
        }
    });

    it('does not leak a compared literal that names a loadable class', function (): void {
        // `Request` exists case-insensitively, so a leaked `request` literal
        // resolves to a class and reaches generated output as a fake response.
        $type = ternaryReturnType("return \$input === 'request' ? 'yes' : 'no';");

        $types = $type instanceof UnionType ? $type->types : [$type];

        expect(array_map(fn($inner) => $inner->id(), $types))
            ->not->toContain('request');

        foreach ($types as $inner) {
            expect($inner)->toBeInstanceOf(StringType::class);
        }
    });

    it('keeps the compared value usable as a branch', function (): void {
        $type = ternaryReturnType("return \$input === 'yes' ? \$input : 'no';");

        $types = $type instanceof UnionType ? $type->types : [$type];

        foreach ($types as $inner) {
            expect($inner)->toBeInstanceOf(StringType::class);
        }
    });

    it('gives a truthiness check the shape of its branches', function (): void {
        // The shape controllers use constantly: build an array when a
        // value is present, null when it is not. The array shape is what the
        // key carries, not the type of the value under test.
        $type = ternaryReturnType("return \$input ? ['name' => 'a', 'size' => 1] : null;");

        $types = $type instanceof UnionType ? $type->types : [$type];

        $shapes = array_values(array_filter($types, fn($inner): bool => $inner instanceof ArrayType));

        expect($shapes)->toHaveCount(1);
        expect(array_keys($shapes[0]->value))->toBe(['name', 'size']);
    });

    it('resolves both sides of a nested ternary', function (): void {
        $type = ternaryReturnType("return \$input === 'a' ? 1 : (\$input === 'b' ? 2 : 3);");

        $types = $type instanceof UnionType ? $type->types : [$type];

        foreach ($types as $inner) {
            expect($inner)->toBeInstanceOf(IntType::class);
        }
    });

    it('still resolves the short form to its one branch', function (): void {
        $type = ternaryReturnType("return \$input ?: 'fallback';");

        $types = $type instanceof UnionType ? $type->types : [$type];

        foreach ($types as $inner) {
            expect($inner)->toBeInstanceOf(StringType::class);
        }
    });

    it('preserves the condition type', function (): void {
        $type = ternaryReturnType('
            $flag = true;
            $label = $flag ? "yes" : "no";

            return $flag;
        ');

        expect($type)->toBeInstanceOf(BoolType::class);
        expect($type->isNullable())->toBeFalse();
    });

    it('preserves the condition type with narrowing callback', function (): void {
        $type = ternaryReturnType('
            /** @var bool|null $flag */
            $flag = true;
            $label = empty($flag) ? "yes" : "no";

            return $flag;
        ');

        expect($type)->toBeInstanceOf(BoolType::class);
        expect($type->isNullable())->toBeTrue();
    });

    it('does not make a false boolean branch nullable', function (): void {
        $type = ternaryReturnType('
            $flag = false;

            return $flag ? true : $flag;
        ');

        $types = $type instanceof UnionType ? $type->types : [$type];

        foreach ($types as $inner) {
            expect($inner)->toBeInstanceOf(BoolType::class);
            expect($inner->isNullable())->toBeFalse();
        }
    });
});
