<?php
declare(strict_types=1);

use Crustum\Investigator\Analyzer\AnalyzedCache;
use Crustum\Investigator\Analyzer\ArrayableResolver;
use Crustum\Investigator\Type\ArrayType;
use Crustum\Investigator\Type\ClassType;
use Crustum\Investigator\Type\StringType;
use TestApp\DTOs\PriceDTO;
use TestApp\DTOs\ScalarJsonDTO;

beforeEach(function (): void {
    AnalyzedCache::clear();
});

afterEach(function (): void {
    AnalyzedCache::clear();
});

it('resolves a scalar JsonSerializable result', function (): void {
    $type = investigator(ArrayableResolver::class)->resolve(new ClassType(ScalarJsonDTO::class));

    expect($type)->toBeInstanceOf(StringType::class);
});

it('continues to resolve array JsonSerializable results', function (): void {
    $type = investigator(ArrayableResolver::class)->resolve(new ClassType(PriceDTO::class));

    expect($type)->toBeInstanceOf(ArrayType::class)
        ->and($type->keys())->toContain('amount', 'currency', 'currency_amount');
});

it('keeps a nullable class nullable', function (): void {
    $type = investigator(ArrayableResolver::class)->resolve(new ClassType(ScalarJsonDTO::class)->nullable());

    expect($type)->toBeInstanceOf(StringType::class)
        ->and($type->isNullable())->toBeTrue();
});

it('does not change the analyzed return type when adding nullability', function (): void {
    investigator(ArrayableResolver::class)->resolve(new ClassType(ScalarJsonDTO::class)->nullable());

    $type = investigator(ArrayableResolver::class)->resolve(new ClassType(ScalarJsonDTO::class));

    expect($type->isNullable())->toBeFalse();
});
