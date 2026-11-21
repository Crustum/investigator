<?php
declare(strict_types=1);

use Crustum\Investigator\Analysis\Scope;
use Crustum\Investigator\Parser\DocBlockParser;
use Crustum\Investigator\Type\ArrayShapeType;
use Crustum\Investigator\Type\BoolType;
use Crustum\Investigator\Type\Contract\Type;
use Crustum\Investigator\Type\FloatType;
use Crustum\Investigator\Type\IntType;
use Crustum\Investigator\Type\MixedType;
use Crustum\Investigator\Type\NeverType;
use Crustum\Investigator\Type\NumberType;
use Crustum\Investigator\Type\StringType;
use Crustum\Investigator\Type\Type as InvestigatorType;
use Crustum\Investigator\Type\UnionType;

beforeEach(function (): void {
    $this->parser = investigatorContainer()->get(DocBlockParser::class);
    $this->parser->setScope(new Scope());
});

it('resolves array-key as integer or string', function (): void {
    [$type] = $this->parser->parseReturn('/** @return array-key */');

    expect($type)->toEqual(new UnionType([new IntType(), new StringType()]));
});

it('resolves array-key in generic arrays and template bounds', function (string $keyType): void {
    $docBlock = "/**\n * @template TKey of array-key\n * @return array<{$keyType}, mixed>\n */";
    $this->parser->parseTemplateTags($docBlock);

    [$type] = $this->parser->parseReturn($docBlock);

    expect($type)->toEqual(new ArrayShapeType(
        new UnionType([new IntType(), new StringType()]),
        new MixedType(),
    ));
})->with(['array-key', 'TKey']);

it('preserves a quoted array-key string literal', function (): void {
    [$type] = $this->parser->parseReturn("/** @return 'array-key' */");

    expect($type)->toEqual(new StringType('array-key'));
});

it('resolves pseudo-types to the types they describe', function (string $docType, Type $expected): void {
    [$type] = $this->parser->parseReturn("/** @return {$docType} */");

    expect($type)->toEqual($expected);
})->with([
    'positive-int' => ['positive-int', new IntType()],
    'non-negative-int' => ['non-negative-int', new IntType()],
    'non-zero-int' => ['non-zero-int', new IntType()],
    'non-empty-string' => ['non-empty-string', new StringType()],
    'numeric-string' => ['numeric-string', new StringType()],
    'lowercase-string' => ['lowercase-string', new StringType()],
    'class-string' => ['class-string', new StringType()],
    'double' => ['double', new FloatType()],
    'boolean' => ['boolean', new BoolType()],
    'number' => ['number', new NumberType()],
    'numeric' => ['numeric', new UnionType([new IntType(), new FloatType(), new StringType()])],
    'scalar' => ['scalar', new UnionType([new IntType(), new FloatType(), new StringType(), new BoolType()])],
    'list' => ['list', new ArrayShapeType(new IntType(), new MixedType())],
    'non-empty-list' => ['non-empty-list', new ArrayShapeType(new IntType(), new MixedType())],
    'non-empty-array' => ['non-empty-array', InvestigatorType::from('array')],
    'never' => ['never', new NeverType()],
    'no-return' => ['no-return', new NeverType()],
]);

it('resolves unmodelled hyphenated pseudo-types to mixed', function (): void {
    [$type] = $this->parser->parseReturn('/** @return callable-array */');

    expect($type)->toEqual(new MixedType());
});

it('preserves quoted pseudo-type string literals', function (): void {
    [$type] = $this->parser->parseReturn("/** @return 'positive-int'|'scalar' */");

    expect($type)->toEqual(new UnionType([new StringType('positive-int'), new StringType('scalar')]));
});

it('resolves pseudo-types inside generic arrays', function (): void {
    [$type] = $this->parser->parseReturn('/** @return array<non-empty-string, positive-int> */');

    expect($type)->toEqual(new ArrayShapeType(new StringType(), new IntType()));
});

it('lets a template named like a pseudo-type win', function (): void {
    $docBlock = "/**\n * @template scalar of string\n * @return scalar\n */";
    $this->parser->parseTemplateTags($docBlock);

    [$type] = $this->parser->parseReturn($docBlock);

    expect($type)->toEqual(new StringType());
});
