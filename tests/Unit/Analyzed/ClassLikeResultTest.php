<?php
declare(strict_types=1);

use Cake\Datasource\EntityInterface;
use Cake\Http\ServerRequest;
use Crustum\Investigator\Analysis\EntityType;
use Crustum\Investigator\Analyzed\ClassLikeResult;
use Crustum\Investigator\Analyzed\MethodResult;
use Crustum\Investigator\Analyzed\PropertyResult;
use Crustum\Investigator\Type\Type;

uses()->group('results');

function createClassLikeResult(array $overrides = []): ClassLikeResult
{
    $defaults = [
        'name' => 'TestClass',
        'namespace' => 'App\\Test',
        'extends' => [],
        'implements' => [],
        'uses' => [],
        'filePath' => '/path/to/TestClass.php',
        'entityType' => EntityType::CLASS_TYPE,
    ];

    $params = array_merge($defaults, $overrides);

    return new ClassLikeResult(
        name: $params['name'],
        namespace: $params['namespace'],
        extends: $params['extends'],
        implements: $params['implements'],
        uses: $params['uses'],
        filePath: $params['filePath'],
        entityType: $params['entityType'],
    );
}

describe('ClassLikeResult basic properties', function (): void {
    it('stores and retrieves name', function (): void {
        $result = createClassLikeResult(['name' => 'UserController']);
        expect($result->name())->toBe('UserController');
    });

    it('stores and retrieves namespace', function (): void {
        $result = createClassLikeResult(['namespace' => 'App\\Http\\Controllers']);
        expect($result->namespace())->toBe('App\\Http\\Controllers');
    });

    it('stores and retrieves file path', function (): void {
        $result = createClassLikeResult(['filePath' => '/app/Controllers/Test.php']);
        expect($result->filePath())->toBe('/app/Controllers/Test.php');
    });
});

describe('extends and implements', function (): void {
    it('returns empty array when no extends', function (): void {
        $result = createClassLikeResult(['extends' => []]);
        expect($result->extends())->toBe([]);
    });

    it('returns parent classes from extends', function (): void {
        $result = createClassLikeResult(['extends' => ['BaseController', 'Controller']]);
        expect($result->extends())->toBe(['BaseController', 'Controller']);
    });

    it('checks if class extends a specific parent', function (): void {
        $result = createClassLikeResult(['extends' => ['BaseController', 'Controller']]);
        expect($result->extends('BaseController'))->toBeTrue();
        expect($result->extends('Controller'))->toBeTrue();
        expect($result->extends('NotAParent'))->toBeFalse();
    });

    it('checks multiple parents at once', function (): void {
        $result = createClassLikeResult(['extends' => ['BaseController', 'Controller']]);
        expect($result->extends('BaseController', 'Controller'))->toBeTrue();
        expect($result->extends('NotAParent', 'BaseController'))->toBeTrue();
        expect($result->extends('NotAParent', 'AlsoNotAParent'))->toBeFalse();
    });

    it('returns implements array', function (): void {
        $result = createClassLikeResult(['implements' => ['SomeInterface']]);
        expect($result->implements())->toBe(['SomeInterface']);
    });

    it('checks if class implements a specific interface', function (): void {
        $result = createClassLikeResult(['implements' => [JsonSerializable::class]]);
        expect($result->implements(JsonSerializable::class))->toBeTrue();
        expect($result->implements('NonExistent'))->toBeFalse();
    });

    it('checks multiple interfaces at once', function (): void {
        $result = createClassLikeResult(['implements' => [JsonSerializable::class, EntityInterface::class]]);
        expect($result->implements(JsonSerializable::class, EntityInterface::class))->toBeTrue();
        expect($result->implements('NonExistent', JsonSerializable::class))->toBeTrue();
    });
});

describe('methods', function (): void {
    it('adds and retrieves methods', function (): void {
        $result = createClassLikeResult();
        $method = new MethodResult('testMethod');

        $result->addMethod($method);

        expect($result->hasMethod('testMethod'))->toBeTrue();
        expect($result->getMethod('testMethod'))->toBe($method);
    });

    it('returns false for non-existent method', function (): void {
        $result = createClassLikeResult();
        expect($result->hasMethod('nonExistent'))->toBeFalse();
    });

    it('returns all public methods', function (): void {
        $result = createClassLikeResult();
        $method1 = new MethodResult('method1');
        $method2 = new MethodResult('method2');

        $result->addMethod($method1);
        $result->addMethod($method2);

        $methods = $result->publicMethods();
        expect($methods)->toHaveCount(2);
        expect(array_keys($methods))->toBe(['method1', 'method2']);
    });
});

describe('properties', function (): void {
    it('adds and retrieves properties', function (): void {
        $result = createClassLikeResult();
        $property = new PropertyResult('testProperty', Type::string());

        $result->addProperty($property);

        expect($result->hasProperty('testProperty'))->toBeTrue();
        expect($result->getProperty('testProperty'))->toBe($property);
    });

    it('returns false for non-existent property', function (): void {
        $result = createClassLikeResult();
        expect($result->hasProperty('nonExistent'))->toBeFalse();
    });

    it('returns only public properties', function (): void {
        $result = createClassLikeResult();
        $publicProp = new PropertyResult('publicProp', Type::string(), 'public');
        $protectedProp = new PropertyResult('protectedProp', Type::string(), 'protected');
        $privateProp = new PropertyResult('privateProp', Type::string(), 'private');

        $result->addProperty($publicProp);
        $result->addProperty($protectedProp);
        $result->addProperty($privateProp);

        $publicProps = $result->publicProperties();
        expect($publicProps)->toHaveCount(1);
        expect($publicProps[0]->name)->toBe('publicProp');
    });
});

describe('uses', function (): void {
    it('checks if use statement exists', function (): void {
        $result = createClassLikeResult(['uses' => ['Request' => ServerRequest::class]]);

        expect($result->hasUse('Request'))->toBeTrue();
        expect($result->hasUse('NonExistent'))->toBeFalse();
    });

    it('returns use statement value', function (): void {
        $result = createClassLikeResult(['uses' => ['Request' => ServerRequest::class]]);

        expect($result->getUse('Request'))->toBe(ServerRequest::class);
        expect($result->getUse('NonExistent'))->toBeNull();
    });
});

describe('serialization helpers', function (): void {
    it('detects JsonSerializable implementation', function (): void {
        $jsonSerializable = createClassLikeResult(['implements' => [JsonSerializable::class]]);
        $notJsonSerializable = createClassLikeResult(['implements' => []]);

        expect($jsonSerializable->isJsonSerializable())->toBeTrue();
        expect($notJsonSerializable->isJsonSerializable())->toBeFalse();
    });

    it('detects entity implementation', function (): void {
        $arrayable = createClassLikeResult(['implements' => [EntityInterface::class]]);
        $notArrayable = createClassLikeResult(['implements' => []]);

        expect($arrayable->isArrayable())->toBeTrue();
        expect($notArrayable->isArrayable())->toBeFalse();
    });

    it('returns jsonSerialize method when JsonSerializable', function (): void {
        $result = createClassLikeResult(['implements' => [JsonSerializable::class]]);
        $method = new MethodResult('jsonSerialize');
        $result->addMethod($method);

        expect($result->asJson())->toBe($method);
    });

    it('returns null for asJson when not JsonSerializable', function (): void {
        $result = createClassLikeResult(['implements' => []]);

        expect($result->asJson())->toBeNull();
    });

    it('returns toArray method when arrayable', function (): void {
        $result = createClassLikeResult(['implements' => [EntityInterface::class]]);
        $method = new MethodResult('toArray');
        $result->addMethod($method);

        expect($result->asArray())->toBe($method);
    });

    it('returns null for asArray when not arrayable', function (): void {
        $result = createClassLikeResult(['implements' => []]);

        expect($result->asArray())->toBeNull();
    });
});
