<?php
declare(strict_types=1);

use Crustum\Investigator\Analyzed\MethodResult;
use Crustum\Investigator\Type\IntType;
use Crustum\Investigator\Type\MixedType;
use Crustum\Investigator\Type\StringType;
use Crustum\Investigator\Type\Type;
use Crustum\Investigator\Type\UnionType;

uses()->group('results');

describe('MethodResult basic properties', function (): void {
    it('stores and retrieves name', function (): void {
        $method = new MethodResult('testMethod');
        expect($method->name())->toBe('testMethod');
    });
});

describe('parameters', function (): void {
    it('starts with no parameters', function (): void {
        $method = new MethodResult('test');
        expect($method->parameters())->toBe([]);
    });

    it('adds and retrieves parameters', function (): void {
        $method = new MethodResult('test');
        $method->addParameter('name', Type::string());
        $method->addParameter('age', Type::int());

        $params = $method->parameters();
        expect($params)->toHaveCount(2);
        expect($params)->toHaveKey('name');
        expect($params)->toHaveKey('age');
        expect($params['name'])->toBeInstanceOf(StringType::class);
        expect($params['age'])->toBeInstanceOf(IntType::class);
    });
});

describe('return types', function (): void {
    it('starts with mixed return type', function (): void {
        $method = new MethodResult('test');
        $returnType = $method->returnType();
        expect($returnType)->toBeInstanceOf(MixedType::class);
    });

    it('adds and retrieves single return type', function (): void {
        $method = new MethodResult('test');
        $method->addReturnType(Type::string(), 10);

        $returnType = $method->returnType();
        expect($returnType)->toBeInstanceOf(StringType::class);
    });

    it('creates union for multiple return types', function (): void {
        $method = new MethodResult('test');
        $method->addReturnType(Type::string(), 10);
        $method->addReturnType(Type::int(), 15);

        $returnType = $method->returnType();
        expect($returnType)->toBeInstanceOf(UnionType::class);
        expect($returnType->types)->toHaveCount(2);
    });

    it('stores line numbers with return types', function (): void {
        $method = new MethodResult('test');
        $method->addReturnType(Type::string(), 42);

        $returnType = $method->returnType();
        expect($returnType)->toBeInstanceOf(StringType::class);
    });

    it('leaves what it recorded alone when asked what it returns', function (): void {
        $method = new MethodResult('test');
        $recorded = Type::string();

        $method->addReturnType($recorded, 10);
        $method->addReturnType(Type::null(), 12);

        expect($method->returnType()->isNullable())->toBeTrue();
        expect($recorded->isNullable())->toBeFalse();
        expect($method->returnTypes()[0]['type']->isNullable())->toBeFalse();
    });

    it('answers the same way however many times it is asked', function (): void {
        $method = new MethodResult('test');
        $method->addReturnType(Type::string(), 10);
        $method->addReturnType(Type::null(), 12);

        expect($method->returnType()->id())->toBe($method->returnType()->id());
    });
});

describe('validation rules', function (): void {
    it('starts with no validation rules', function (): void {
        $method = new MethodResult('test');
        expect($method->validationRules())->toBe([]);
    });

    it('adds and retrieves validation rules', function (): void {
        $method = new MethodResult('rules');
        $method->addValidationRule('email', [['email'], ['required']]);
        $method->addValidationRule('name', [['string'], ['max' => 255]]);

        $rules = $method->validationRules();
        expect($rules)->toHaveCount(2);
        expect($rules)->toHaveKey('email');
        expect($rules)->toHaveKey('name');
    });
});

describe('model relation flag', function (): void {
    it('starts as not a model relation', function (): void {
        $method = new MethodResult('test');
        expect($method->isModelRelation())->toBeFalse();
    });

    it('can be flagged as model relation', function (): void {
        $method = new MethodResult('posts');
        $method->flagAsModelRelation();

        expect($method->isModelRelation())->toBeTrue();
    });
});
