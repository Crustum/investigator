<?php
declare(strict_types=1);

use Cake\Http\ServerRequest;
use Cake\View\View as CakeView;
use Crustum\Investigator\Type\ArrayType;
use Crustum\Investigator\Type\ClassType;
use Crustum\Investigator\Type\Entity\ResourceResponse;
use Crustum\Investigator\Type\IntType;
use Crustum\Investigator\Type\StringType;
use Crustum\Investigator\Type\Type;
use Crustum\Investigator\Type\UnionType;

uses()->group('types');

describe('UnionType', function (): void {
    it('stores multiple types', function (): void {
        $union = new UnionType([Type::string(), Type::int()]);

        expect($union->types)->toHaveCount(2);
        expect($union->types[0])->toBeInstanceOf(StringType::class);
        expect($union->types[1])->toBeInstanceOf(IntType::class);
    });

    it('preserves distinct class types alongside resource responses', function (): void {
        $named = new ResourceResponse(CakeView::class, Type::array(['count' => Type::int(42)]), isCollection: true);
        $anonymous = new ClassType(ServerRequest::class);

        expect(Type::union($named, $anonymous))->toEqual(new UnionType([$named, $anonymous]));
    });

    it('provides unique id based on types', function (): void {
        $union1 = new UnionType([Type::string('hello'), Type::int(1)]);
        $union2 = new UnionType([Type::string('hello'), Type::int(1)]);
        $union3 = new UnionType([Type::string('hello'), Type::int(2)]);

        expect($union1->id())->toBe($union2->id());
        expect($union1->id())->not->toBe($union3->id());
    });

    it('collapses to simplified union', function (): void {
        $union = new UnionType([Type::string(), Type::int()]);

        $collapsed = $union->collapse();

        expect($collapsed)->toBeInstanceOf(UnionType::class);
    });

    it('collapses multiple array types to single array', function (): void {
        $array1 = Type::array(['name' => Type::string('Joe')]);
        $array2 = Type::array(['name' => Type::string('Jane'), 'age' => Type::int(30)]);

        $union = new UnionType([$array1, $array2]);
        $collapsed = $union->collapse();

        expect($collapsed)->toBeInstanceOf(ArrayType::class);
        expect(array_keys($collapsed->value))->toContain('name');
        expect(array_keys($collapsed->value))->toContain('age');
    });

    it('marks shared keys as required when collapsing arrays', function (): void {
        $array1 = Type::array(['name' => Type::string('Joe'), 'id' => Type::int(1)]);
        $array2 = Type::array(['name' => Type::string('Jane'), 'id' => Type::int(2)]);

        $union = new UnionType([$array1, $array2]);
        $collapsed = $union->collapse();

        expect($collapsed)->toBeInstanceOf(ArrayType::class);
        expect($collapsed->value['name']->isOptional())->toBeFalse();
        expect($collapsed->value['id']->isOptional())->toBeFalse();
    });

    it('marks non-shared keys as optional when collapsing arrays', function (): void {
        $array1 = Type::array(['name' => Type::string('Joe')]);
        $array2 = Type::array(['name' => Type::string('Jane'), 'age' => Type::int(30)]);

        $union = new UnionType([$array1, $array2]);
        $collapsed = $union->collapse();

        expect($collapsed)->toBeInstanceOf(ArrayType::class);
        expect($collapsed->value['name']->isOptional())->toBeFalse();
        expect($collapsed->value['age']->isOptional())->toBeTrue();
        expect($array2->value['age']->isOptional())->toBeFalse();
    });
});
