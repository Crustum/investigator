<?php
declare(strict_types=1);

use Crustum\Investigator\Analyzer\AnalyzedCache;
use Crustum\Investigator\Analyzer\ResourceAnalyzer;
use Crustum\Investigator\Type\ArrayShapeType;
use Crustum\Investigator\Type\ArrayType;
use Crustum\Investigator\Type\Entity\ResourceResponse;
use TestApp\DTOs\ScalarJsonDTO;
use TestApp\Model\Entity\User;

uses()->group('integration');

beforeEach(function (): void {
    AnalyzedCache::clear();
});

afterEach(function (): void {
    AnalyzedCache::clear();
});

describe('ResourceAnalyzer entity responses', function (): void {
    it('builds a ResourceResponse from an entity serialized shape', function (): void {
        $response = investigator(ResourceAnalyzer::class)->buildResourceResponse(User::class);

        expect($response)->toBeInstanceOf(ResourceResponse::class);
        expect($response->isCollection)->toBeFalse();
        expect($response->wrap)->toBeNull();

        $data = $response->data;

        expect($data)->toBeInstanceOf(ArrayType::class);
        expect($data->keys())->toContain('id', 'name', 'email', 'posts', 'formatted_name', 'money');
    });

    it('builds a collection ResourceResponse from an entity shape', function (): void {
        $response = investigator(ResourceAnalyzer::class)->buildResourceResponse(User::class, true);

        expect($response)->toBeInstanceOf(ResourceResponse::class);
        expect($response->isCollection)->toBeTrue();
        expect($response->data->keys())->toContain('id', 'posts');
        expect($response->payload())->toBeInstanceOf(ArrayShapeType::class);
    });

    it('returns null for a class that is not an entity', function (): void {
        expect(investigator(ResourceAnalyzer::class)->buildResourceResponse(ScalarJsonDTO::class))->toBeNull();
    });

    it('returns null for an unknown class', function (): void {
        expect(investigator(ResourceAnalyzer::class)->buildResourceResponse('App\\Missing\\Thing'))->toBeNull();
    });

    it('keeps entity construction analysis on the entity type', function (): void {
        $fixture = createPhpFixture('
namespace App;

use TestApp\\Model\\Entity\\User;

class Factory
{
    public function make(): User
    {
        return new User();
    }
}');

        $returnType = investigatorAnalyzer()->analyze($fixture)->result()->getMethod('make')->returnType();

        expect($returnType->value)->toBe(User::class);

        unlink($fixture);
    });
});
