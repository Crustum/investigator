<?php
declare(strict_types=1);

use Cake\Http\ServerRequest;
use Cake\Utility\Text;
use Crustum\Investigator\Support\Util;
use Crustum\Investigator\Test\Fixture\CaseProbe;
use Crustum\Investigator\Type\ClassType;
use Crustum\Investigator\Type\StringType;
use Crustum\Investigator\Type\Type;

uses()->group('integration');

describe('Util::isClassOrInterface', function (): void {
    it('accepts a class written the way it is declared', function (): void {
        expect(Util::isClassOrInterface(ServerRequest::class))->toBeTrue();
        expect(Util::isClassOrInterface(Text::class))->toBeTrue();
        expect(Util::isClassOrInterface(Util::class))->toBeTrue();
    });

    it('tells an alias apart from a differently cased spelling of it', function (): void {
        if (!class_exists('CaseProbe', false)) {
            class_alias(CaseProbe::class, 'CaseProbe');
        }

        expect(Util::isClassOrInterface('CaseProbe'))->toBeTrue();
        expect(Util::isClassOrInterface('caseprobe'))->toBeFalse();
    });

    it('rejects a bare literal that names no class', function (): void {
        expect(Util::isClassOrInterface('request'))->toBeFalse();
        expect(Util::isClassOrInterface('view'))->toBeFalse();
        expect(Util::isClassOrInterface('config'))->toBeFalse();
    });
});

describe('Type::string', function (): void {
    it('keeps ordinary literals as strings', function (): void {
        foreach (['view', 'cache', 'request', 'config', 'value', 'now', 'banana'] as $literal) {
            expect(Type::string($literal))
                ->toBeInstanceOf(StringType::class, "expected '{$literal}' to stay a string");
        }
    });

    it('still recognises real class names', function (): void {
        expect(Type::string(ServerRequest::class))->toBeInstanceOf(ClassType::class);
        expect(Type::string(Text::class))->toBeInstanceOf(ClassType::class);
    });
});
