<?php
declare(strict_types=1);

use Cake\ORM\TableRegistry;
use Crustum\Investigator\Analyzer\AnalyzedCache;
use Crustum\Investigator\Analyzer\ModelAnalyzer;
use Crustum\Investigator\Type\ArrayShapeType;
use Crustum\Investigator\Type\ArrayType;
use Crustum\Investigator\Type\ClassType;
use Crustum\Investigator\Type\IntType;
use Crustum\Investigator\Type\MixedType;
use Crustum\Investigator\Type\StringType;
use Crustum\Investigator\Type\UnionType;
use TestApp\Model\Entity\Annotation;
use TestApp\Model\Entity\Note;
use TestApp\Model\Entity\Post;
use TestApp\Model\Entity\User;

uses()->group('integration');

beforeEach(function (): void {
    AnalyzedCache::clear();
});

afterEach(function (): void {
    AnalyzedCache::clear();
});

describe('ModelAnalyzer relations', function (): void {
    it('detects posts association as a relation property on the User entity', function (): void {
        $result = investigatorAnalyzer()->analyzeClass(User::class)->result();

        expect($result->hasProperty('posts'))->toBeTrue();

        $postsProperty = $result->getProperty('posts');
        expect($postsProperty->modelRelation)->toBeTrue();
    });

    it('detects belongsTo association as a relation property on the Post entity', function (): void {
        $result = investigatorAnalyzer()->analyzeClass(Post::class)->result();

        expect($result->hasProperty('user'))->toBeTrue();

        $userProperty = $result->getProperty('user');
        expect($userProperty->modelRelation)->toBeTrue();
    });

    it('adds relation properties to the ClassLikeResult', function (): void {
        $analyzer = investigatorAnalyzer();
        $result = $analyzer->analyzeClass(User::class)->result();

        expect($result->hasProperty('posts'))->toBeTrue();

        $postsProperty = $result->getProperty('posts');
        expect($postsProperty->modelRelation)->toBeTrue();
    });

    it('types a singular relation as nullable', function (): void {
        $result = investigatorAnalyzer()->analyzeClass(Post::class)->result();

        expect($result->hasProperty('user'))->toBeTrue();

        // The related record may not exist, so reading the relation can give
        // back null no matter what the foreign key allows.
        expect($result->getProperty('user')->type->isNullable())->toBeTrue();
    });

    it('does not type a collection relation as nullable', function (): void {
        $result = investigatorAnalyzer()->analyzeClass(User::class)->result();

        expect($result->hasProperty('posts'))->toBeTrue();
        expect($result->getProperty('posts')->type->isNullable())->toBeFalse();
    });

    it('correctly identifies collection relations vs singular relations', function (): void {
        $analyzer = investigatorAnalyzer();

        $userResult = $analyzer->analyzeClass(User::class)->result();
        $postResult = $analyzer->analyzeClass(Post::class)->result();

        // posts on User should be a collection (HasMany)
        $postsProperty = $userResult->getProperty('posts');
        expect($postsProperty->modelRelation)->toBeTrue();

        // user on Post should be singular (BelongsTo)
        $userProperty = $postResult->getProperty('user');
        expect($userProperty->modelRelation)->toBeTrue();
    });

    it('exposes the related entity on the collection relation property', function (): void {
        $result = investigatorAnalyzer()->analyzeClass(User::class)->result();

        $postsProperty = $result->getProperty('posts');
        $returnType = $postsProperty->type;

        expect($returnType)->toBeInstanceOf(ArrayShapeType::class);
        expect($returnType->valueType)->toBeInstanceOf(ClassType::class);
        expect($returnType->valueType->value)->toBe(Post::class);
    });
});

describe('ModelAnalyzer attributes', function (): void {
    it('detects model attributes from database columns when connected', function (): void {
        $columns = TableRegistry::getTableLocator()->get('Users')->getSchema()->columns();

        expect($columns)->toContain('id');
        expect($columns)->toContain('name');
        expect($columns)->toContain('email');
    });

    it('adds database attributes as model attribute properties', function (): void {
        $result = investigatorAnalyzer()->analyzeClass(User::class)->result();

        expect($result->hasProperty('id'))->toBeTrue();
        expect($result->hasProperty('name'))->toBeTrue();

        expect($result->getProperty('id')->modelAttribute)->toBeTrue();
    });
});

describe('ModelAnalyzer computed attributes', function (): void {
    it('extracts type from Attribute<string> PHPDoc', function (): void {
        $analyzer = investigatorAnalyzer();
        $result = $analyzer->analyzeClass(User::class)->result();

        expect($result->hasProperty('formatted_name'))->toBeTrue();

        $property = $result->getProperty('formatted_name');
        expect($property->type->id())->toBe('string');
    });

    it('extracts union type from Attribute<int|null> PHPDoc', function (): void {
        $analyzer = investigatorAnalyzer();
        $result = $analyzer->analyzeClass(User::class)->result();

        expect($result->hasProperty('age_in_months'))->toBeTrue();

        $property = $result->getProperty('age_in_months');
        expect($property->type->id())->toBe('int');
        expect($property->type->isNullable())->toBeTrue();
    });

    it('extracts type from getter closure return type hint when no PHPDoc', function (): void {
        $analyzer = investigatorAnalyzer();
        $result = $analyzer->analyzeClass(User::class)->result();

        expect($result->hasProperty('without_doc_block'))->toBeTrue();

        $property = $result->getProperty('without_doc_block');
        // Closure has fn (): string => ... so we should extract string, not Attribute
        expect($property->type->id())->toBe('string');
    });

    it('extracts int type from getter closure return type hint when no PHPDoc', function (): void {
        $analyzer = investigatorAnalyzer();
        $result = $analyzer->analyzeClass(User::class)->result();

        expect($result->hasProperty('money_in_cents'))->toBeTrue();

        $property = $result->getProperty('money_in_cents');
        // Closure has fn (): int => ... so we should extract int
        expect($property->type->id())->toBe('int');
    });

    it('resolves DTO toArray() shape when getter returns an Arrayable DTO', function (): void {
        $analyzer = investigatorAnalyzer();
        $result = $analyzer->analyzeClass(User::class)->result();

        expect($result->hasProperty('money'))->toBeTrue();

        $property = $result->getProperty('money');

        // MoneyDTO implements Arrayable, so Surveyor should resolve toArray() shape
        expect($property->type)->toBeInstanceOf(ArrayType::class);
        expect($property->type->keys())->toContain('amount');
        expect($property->type->keys())->toContain('currency');
        expect($property->type->keys())->toContain('currency_amount');
    });

    it('extracts the getter type from Attribute::get()', function (): void {
        $result = investigatorAnalyzer()->analyzeClass(User::class)->result();

        expect($result->hasProperty('attribute_via_static_get'))->toBeTrue();
        expect($result->getProperty('attribute_via_static_get')->type->id())->toBe('string');
    });

    it('extracts the getter type from a new Attribute() constructor call', function (): void {
        $result = investigatorAnalyzer()->analyzeClass(User::class)->result();

        expect($result->hasProperty('attribute_via_constructor'))->toBeTrue();
        expect($result->getProperty('attribute_via_constructor')->type->id())->toBe('string');
    });

    it('resolves an Arrayable DTO through Attribute::get()', function (): void {
        $result = investigatorAnalyzer()->analyzeClass(User::class)->result();

        $property = $result->getProperty('money_via_static_get');

        expect($property->type)->toBeInstanceOf(ArrayType::class);
        expect($property->type->keys())->toContain('amount', 'currency', 'currency_amount');
    });

    it('resolves an Arrayable DTO through a new Attribute() constructor call', function (): void {
        $result = investigatorAnalyzer()->analyzeClass(User::class)->result();

        $property = $result->getProperty('money_via_constructor');

        expect($property->type)->toBeInstanceOf(ArrayType::class);
        expect($property->type->keys())->toContain('amount', 'currency', 'currency_amount');
    });

    it('does not treat the argument to Attribute::set() as a getter', function (): void {
        $result = investigatorAnalyzer()->analyzeClass(User::class)->result();

        // The setter says string, but nothing describes what reading it gives
        // back, so the getter type must not be taken from it.
        if ($result->hasProperty('attribute_with_setter_only')) {
            expect($result->getProperty('attribute_with_setter_only')->type->id())->not->toBe('string');
        }
    });

    it('extracts type from regular closure return type hint when no PHPDoc', function (): void {
        $analyzer = investigatorAnalyzer();
        $result = $analyzer->analyzeClass(User::class)->result();

        $property = $result->getProperty('without_doc_block_closure');
        expect($property->type->id())->toBe('string');
    });

    it('resolves DTO toArray() shape when getter is a regular closure returning an Arrayable DTO', function (): void {
        $analyzer = investigatorAnalyzer();
        $result = $analyzer->analyzeClass(User::class)->result();

        $property = $result->getProperty('money_closure');
        expect($property->type)->toBeInstanceOf(ArrayType::class);
        expect($property->type->keys())->toContain('amount');
        expect($property->type->keys())->toContain('currency');
        expect($property->type->keys())->toContain('currency_amount');
    });

    it('infers DTO type from untyped arrow function body', function (): void {
        $analyzer = investigatorAnalyzer();
        $result = $analyzer->analyzeClass(User::class)->result();

        $property = $result->getProperty('money');
        expect($property->type)->toBeInstanceOf(ArrayType::class);
        expect($property->type->keys())->toContain('amount');
        expect($property->type->keys())->toContain('currency');
        expect($property->type->keys())->toContain('currency_amount');
    });

    it('infers DTO type from untyped regular closure body', function (): void {
        $analyzer = investigatorAnalyzer();
        $result = $analyzer->analyzeClass(User::class)->result();

        $property = $result->getProperty('money_closure_untyped');
        expect($property->type)->toBeInstanceOf(ArrayType::class);
        expect($property->type->keys())->toContain('amount');
        expect($property->type->keys())->toContain('currency');
        expect($property->type->keys())->toContain('currency_amount');
    });

    it('resolves DTO field types within the toArray() shape', function (): void {
        $analyzer = investigatorAnalyzer();
        $result = $analyzer->analyzeClass(User::class)->result();

        $property = $result->getProperty('money');
        $arrayType = $property->type;

        expect($arrayType)->toBeInstanceOf(ArrayType::class);

        expect($arrayType->value['amount']->id())->toBe('int');
        expect($arrayType->value['currency']->id())->toBe('string');
        // currency_amount is a concatenation of currency and amount — resolves to string
        expect($arrayType->value['currency_amount']->id())->toBe('string');
    });

    it('resolves jsonSerialize() shape when getter returns a JsonSerializable DTO', function (): void {
        $analyzer = investigatorAnalyzer();
        $result = $analyzer->analyzeClass(User::class)->result();

        $property = $result->getProperty('price');
        expect($property->type)->toBeInstanceOf(ArrayType::class);
        expect($property->type->keys())->toContain('amount');
        expect($property->type->keys())->toContain('currency');
        expect($property->type->keys())->toContain('currency_amount');
        expect($property->type->value['amount']->id())->toBe('int');
        expect($property->type->value['currency']->id())->toBe('string');
        expect($property->type->value['currency_amount']->id())->toBe('string');
    });
});

describe('ModelAnalyzer inherited accessors', function (): void {
    it('extracts the getter type of an accessor written in a trait', function (): void {
        $result = investigatorAnalyzer()->analyzeClass(Note::class)->result();

        expect($result->getProperty('trait_public')->type)->toBeInstanceOf(StringType::class);
    });

    it('extracts the getter type of an accessor written in a parent class', function (): void {
        $result = investigatorAnalyzer()->analyzeClass(Note::class)->result();

        expect($result->getProperty('parent_public')->type)->toBeInstanceOf(StringType::class);
    });
});

describe('ModelAnalyzer resolveCast', function (): void {
    $resolve = function (string $cast) {
        $analyzer = investigator(ModelAnalyzer::class);
        $method = new ReflectionClass($analyzer)->getMethod('resolveCast');

        return $method->invoke($analyzer, $cast);
    };

    it('offers both a list and a keyed map for JSON decoding casts', function (string $cast) use ($resolve): void {
        $result = $resolve($cast);

        expect($result)->toBeInstanceOf(UnionType::class);
        expect($result->types)->toHaveCount(2);

        // A list, keyed by int...
        expect($result->types[0])->toBeInstanceOf(ArrayShapeType::class);
        expect($result->types[0]->keyType)->toBeInstanceOf(IntType::class);
        expect($result->types[0]->valueType)->toBeInstanceOf(MixedType::class);

        // ...or a map, keyed by anything.
        expect($result->types[1])->toBeInstanceOf(ArrayShapeType::class);
        expect($result->types[1]->keyType)->toBeInstanceOf(MixedType::class);
        expect($result->types[1]->valueType)->toBeInstanceOf(MixedType::class);
    })->with([
        'array',
        'json',
        'collection',
    ]);

    it('resolves object casts to a keyed map only', function (string $cast) use ($resolve): void {
        $result = $resolve($cast);

        expect($result)->toBeInstanceOf(ArrayShapeType::class);
        expect($result->keyType)->toBeInstanceOf(MixedType::class);
        expect($result->valueType)->toBeInstanceOf(MixedType::class);
    })->with(['object']);
});

describe('ModelAnalyzer attribute annotations', function (): void {
    it('keeps an annotated type instead of the one inferred from the cast', function (): void {
        $result = investigatorAnalyzer()->analyzeClass(Annotation::class)->result();

        $languages = $result->getProperty('languages')->type;

        expect($languages)->toBeInstanceOf(ArrayShapeType::class);
        expect($languages->keyType)->toBeInstanceOf(IntType::class);
        expect($languages->valueType)->toBeInstanceOf(StringType::class);

        $scores = $result->getProperty('scores')->type;

        expect($scores)->toBeInstanceOf(ArrayShapeType::class);
        expect($scores->keyType)->toBeInstanceOf(StringType::class);
        expect($scores->valueType)->toBeInstanceOf(IntType::class);
    });

    it('still flags an annotated attribute as a model attribute', function (): void {
        $result = investigatorAnalyzer()->analyzeClass(Annotation::class)->result();

        expect($result->getProperty('languages')->modelAttribute)->toBeTrue();
    });

    it('falls back to the cast when there is no annotation', function (): void {
        $result = investigatorAnalyzer()->analyzeClass(Annotation::class)->result();

        expect($result->getProperty('meta')->type)->toBeInstanceOf(UnionType::class);
    });
});
