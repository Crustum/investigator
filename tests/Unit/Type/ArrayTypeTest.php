<?php
declare(strict_types=1);

use Crustum\Investigator\Type\ArrayShapeType;
use Crustum\Investigator\Type\ArrayType;
use Crustum\Investigator\Type\MixedType;
use Crustum\Investigator\Type\Type;
use Crustum\Investigator\Type\UnionType;

uses()->group('types');

describe('ArrayType', function (): void {
    it('stores array value', function (): void {
        $array = Type::array(['key' => Type::string()]);

        expect($array)->toBeInstanceOf(ArrayType::class);
        expect($array->value)->toHaveKey('key');
    });

    it('returns array keys', function (): void {
        $array = Type::array([
            'name' => Type::string(),
            'age' => Type::int(),
        ]);

        expect($array->keys())->toBe(['name', 'age']);
    });

    it('returns key type as union of all key types', function (): void {
        $array = Type::array([
            'name' => Type::string(),
            0 => Type::int(),
        ]);

        $keyType = $array->keyType();
        expect($keyType)->toBeInstanceOf(UnionType::class);
    });

    it('returns union of string and int for empty array key type', function (): void {
        $array = Type::array([]);

        $keyType = $array->keyType();
        expect($keyType)->toBeInstanceOf(UnionType::class);
    });

    it('returns value type as union of all value types', function (): void {
        $array = Type::array([
            'name' => Type::string('Joe'),
            'age' => Type::int(30),
        ]);

        $valueType = $array->valueType();
        expect($valueType)->toBeInstanceOf(UnionType::class);
        expect($valueType->types)->toHaveCount(2);
    });

    it('returns mixed for empty array value type', function (): void {
        $array = Type::array([]);

        $valueType = $array->valueType();
        expect($valueType)->toBeInstanceOf(MixedType::class);
    });

    it('detects list arrays', function (): void {
        $list = Type::array([0 => Type::string(), 1 => Type::string()]);
        $assoc = Type::array(['a' => Type::string(), 'b' => Type::string()]);

        expect($list->isList())->toBeTrue();
        expect($assoc->isList())->toBeFalse();
    });

    it('provides unique id based on value', function (): void {
        $array1 = Type::array(['name' => Type::string()]);
        $array2 = Type::array(['name' => Type::string()]);
        $array3 = Type::array(['age' => Type::int()]);

        expect($array1->id())->toBe($array2->id());
        expect($array1->id())->not->toBe($array3->id());
    });

    it('is more specific than ArrayShapeType when not empty', function (): void {
        $array = Type::array(['name' => Type::string()]);
        $shape = Type::arrayShape(Type::string(), Type::mixed());

        expect($array->isMoreSpecificThan($shape))->toBeTrue();
    });

    it('is not more specific when empty', function (): void {
        $array = Type::array([]);
        $shape = Type::arrayShape(Type::string(), Type::mixed());

        expect($array->isMoreSpecificThan($shape))->toBeFalse();
    });
});

describe('ArrayShapeType', function (): void {
    it('creates array shape with key and item types', function (): void {
        $shape = Type::arrayShape(Type::string(), Type::int());

        expect($shape)->toBeInstanceOf(ArrayShapeType::class);
    });
});
