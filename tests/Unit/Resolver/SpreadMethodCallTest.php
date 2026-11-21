<?php
declare(strict_types=1);

use Crustum\Investigator\Analyzer\AnalyzedCache;
use Crustum\Investigator\Type\ArrayType;
use TestApp\Form\Concerns\HasPriceRulesTrait;

uses()->group('integration');

beforeEach(function (): void {
    AnalyzedCache::clear();
});

afterEach(function (): void {
    AnalyzedCache::clear();
});

describe('a method call spread or merged into an array', function (): void {
    it('keeps the keys returned by a method from a trait', function (): void {
        $returnType = analyzeFile('Form/StoreGroupForm.php')
            ->result()
            ->getMethod('rules')
            ->returnType();

        expect($returnType)->toBeInstanceOf(ArrayType::class);
        expect($returnType->keys())->toContain('name', 'price_amount', 'price_currency');
    });

    it('keeps the keys returned by a method whose docblock only names the key and value types', function (): void {
        $returnType = analyzeFile('Form/StoreGroupForm.php')
            ->result()
            ->getMethod('rules')
            ->returnType();

        expect($returnType->keys())->toContain('note');
    });

    it('keeps the keys returned by a method written further down the class', function (): void {
        $returnType = analyzeFile('Form/StoreGroupForm.php')
            ->result()
            ->getMethod('rules')
            ->returnType();

        expect($returnType->keys())->toContain('email');
    });

    it('follows a method further down that spreads one further down still', function (): void {
        $returnType = analyzeFile('Form/StoreGroupForm.php')
            ->result()
            ->getMethod('rules')
            ->returnType();

        expect($returnType->keys())->toContain('city');
    });

    it('collects the validation rules that were spread in', function (): void {
        $rules = analyzeFile('Form/StoreGroupForm.php')
            ->result()
            ->getMethod('rules')
            ->validationRules();

        expect(array_keys($rules))->toBe(['name', 'price_amount', 'price_currency', 'note', 'email', 'city']);
        expect($rules['price_amount'])->toBe([
            ['Required', []],
            ['Numeric', []],
            ['Min', ['0']],
        ]);
    });

    it('keeps the keys when the array is made of nothing but spreads', function (): void {
        $returnType = analyzeFile('Form/StoreGroupForm.php')
            ->result()
            ->getMethod('onlySpreads')
            ->returnType();

        expect($returnType)->toBeInstanceOf(ArrayType::class);
        expect($returnType->keys())->toBe(['price_amount', 'price_currency', 'note']);
    });

    it('keeps the keys of a method call handed to array_merge', function (): void {
        $returnType = analyzeFile('Form/StoreGroupForm.php')
            ->result()
            ->getMethod('merged')
            ->returnType();

        expect($returnType)->toBeInstanceOf(ArrayType::class);
        expect($returnType->keys())->toBe(['price_amount', 'price_currency', 'name']);
    });

    it('leaves the declared type alone when the body does not return a literal', function (): void {
        $returnType = analyzeFile('Spreading/Unanswerable.php')
            ->result()
            ->getMethod('rules')
            ->returnType();

        expect($returnType)->toBeInstanceOf(ArrayType::class);
        expect($returnType->keys())->toBe(['name']);
    });

    it('settles two methods that spread each other', function (): void {
        $result = analyzeFile('Spreading/Circular.php')->result();

        expect($result->getMethod('first')->returnType()->keys())->toEqualCanonicalizing(['first', 'second']);
        expect($result->getMethod('second')->returnType()->keys())->toEqualCanonicalizing(['first', 'second']);
    });
});

describe('a method further down the class', function (): void {
    it("keeps a trait's own methods when the trait is analyzed on its own", function (): void {
        $result = analyzeFile('Form/Concerns/HasPriceRulesTrait.php')->result();

        expect($result->name())->toBe(HasPriceRulesTrait::class);
        expect($result->getMethod('priceRules')->returnType()->keys())->toBe(['price_amount', 'price_currency']);
    });

    it('does not grow the answer of a method that only asks for itself', function (): void {
        $returnType = analyzeFile('Spreading/Recursive.php')
            ->result()
            ->getMethod('ancestors')
            ->returnType();

        expect($returnType)->toBeInstanceOf(ArrayType::class);
        expect($returnType->value)->toHaveCount(1);
    });

    it('gives the same keys whichever order the methods are written in', function (): void {
        $result = analyzeFile('Form/StoreGroupForm.php')->result();

        expect($result->getMethod('contactRules')->returnType()->keys())->toBe(['email', 'city']);
        expect($result->getMethod('rules')->returnType()->keys())
            ->toBe(['name', 'price_amount', 'price_currency', 'note', 'email', 'city']);
    });
});
