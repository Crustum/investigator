<?php
declare(strict_types=1);

use Crustum\Investigator\Analysis\Scope;
use Crustum\Investigator\Reflector\Reflector;
use Crustum\Investigator\Type\BoolType;
use Crustum\Investigator\Type\IntType;

beforeEach(function (): void {
    $this->reflector = investigatorContainer()->get(Reflector::class);
    $this->reflector->setScope(new Scope());
});

it('resolves known DatePeriod properties', function (): void {
    expect($this->reflector->propertyType('recurrences', DatePeriod::class))->toBeInstanceOf(IntType::class);
    expect($this->reflector->propertyType('include_start_date', DatePeriod::class))->toBeInstanceOf(BoolType::class);
    expect($this->reflector->propertyType('include_end_date', DatePeriod::class))->toBeInstanceOf(BoolType::class);
});

it('resolves known DateInterval properties', function (): void {
    expect($this->reflector->propertyType('days', DateInterval::class))->toBeInstanceOf(IntType::class);
});

it('returns null for unknown date properties instead of throwing', function (string $class, string $property): void {
    expect($this->reflector->propertyType($property, $class))->toBeNull();
})->with([
    [DatePeriod::class, 'timezone'],
    [DatePeriod::class, 'nope'],
    [DateInterval::class, 'from_string'],
    [DateInterval::class, 'nope'],
]);
