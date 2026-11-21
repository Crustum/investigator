<?php
declare(strict_types=1);

use Crustum\Investigator\Analyzer\AnalyzedCache;
use Crustum\Investigator\Type\ClassType;
use TestApp\Model\Entity\User;

uses()->group('integration');

beforeEach(function (): void {
    AnalyzedCache::clear();
});

afterEach(function (): void {
    AnalyzedCache::clear();
});

describe('Static helper method resolution', function (): void {
    it('resolves a method the helper declares itself from that declaration', function (): void {
        $fixture = createPhpFixture('
namespace App;

use TestApp\\Facades\\CurrentUser;

class ProfileController
{
    public function owner()
    {
        return CurrentUser::user();
    }
}');

        $returnType = investigatorAnalyzer()->analyze($fixture)->result()->getMethod('owner')->returnType();

        expect($returnType)->toBeInstanceOf(ClassType::class);
        expect($returnType->value)->toBe(User::class);

        unlink($fixture);
    });
});
