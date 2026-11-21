<?php
declare(strict_types=1);

use Crustum\Investigator\Analysis\Scope;
use Crustum\Investigator\Analyzer\AnalyzedCache;
use Crustum\Investigator\Type\Contract\Type as TypeContract;
use TestApp\Determinism\Cycle\Beta;
use TestApp\Determinism\Types\Marker;

uses()->group('integration');

beforeEach(function (): void {
    AnalyzedCache::clear();
});

afterEach(function (): void {
    AnalyzedCache::clear();
});

function determinismFixture(string $name): string
{
    return dirname(__DIR__, 2) . '/TestApp/Determinism/' . $name;
}

/**
 * The part of an analyzed file a dependent can observe: its methods, their
 * parameters and what they return.
 *
 * @return list<string>
 */
function surfaceOf(?Scope $scope): array
{
    $result = $scope?->result();

    if ($result === null) {
        return [];
    }

    $describe = fn(?TypeContract $type): string => $type instanceof TypeContract
        ? $type::class . ':' . $type->id() . ($type->isNullable() ? '|null' : '')
        : '-';

    $lines = [];

    foreach ($result->publicMethods() as $name => $method) {
        $parameters = [];

        foreach ($method->parameters() as $parameter => $type) {
            $parameters[] = $parameter . ' ' . $describe($type);
        }

        $lines[] = $name . '(' . implode(', ', $parameters) . '): ' . $describe($method->returnType());
    }

    sort($lines);

    return $lines;
}

it("resolves a file's own imports after analyzing another file", function (): void {
    $analyzed = investigatorAnalyzer()->analyze(determinismFixture('Outer.php'));

    $stamp = $analyzed->result()->getMethod('stamp');

    expect($stamp->parameters()['marker']->id())->toBe(Marker::class);
    expect($stamp->returnType()->id())->toBe(Marker::class);
});

it('gives the same surface whichever file is analyzed first', function (): void {
    $analyzer = investigatorAnalyzer();

    $first = surfaceOf($analyzer->analyze(determinismFixture('Outer.php'))->analyzed());

    expect($first)->not->toBeEmpty();

    AnalyzedCache::clear();

    $analyzer = investigatorAnalyzer();
    $analyzer->analyze(determinismFixture('Nested.php'));

    $second = surfaceOf($analyzer->analyze(determinismFixture('Outer.php'))->analyzed());

    expect($second)->toBe($first);
});

it('settles a cycle member against the finished analysis of the other member', function (): void {
    $analyzer = investigatorAnalyzer();

    // Alpha is analyzed from inside Beta, so it asks what Beta::make() returns
    // while Beta is still open.
    $analyzer->analyze(determinismFixture('Cycle/Beta.php'));

    $alpha = $analyzer->analyze(determinismFixture('Cycle/Alpha.php'))->result();

    expect($alpha->getMethod('beta')->returnType()->id())->toBe(Beta::class);
});
