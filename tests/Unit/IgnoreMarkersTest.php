<?php
declare(strict_types=1);

use Crustum\Investigator\Support\Markers;

uses()->group('unit');

beforeEach(function (): void {
    Markers::reset();
    Markers::registerTags('viator-ignore');
});

afterEach(function (): void {
    Markers::reset();
});

describe('ignore markers on keys', function (): void {
    it('marks the key after a marker comment', function (): void {
        $code = "<?php\n\$a = [\n// @viator-ignore\n'secret' => 1,\n'public' => 2,\n];";
        $keyPos = strpos($code, "'secret'");
        expect($keyPos)->not->toBeFalse();
        expect(Markers::isIgnoredKey($code, (int)$keyPos))->toBeTrue();

        $publicPos = strpos($code, "'public'");
        expect(Markers::isIgnoredKey($code, (int)$publicPos))->toBeFalse();
    });

    it('ignores function and const uses', function (): void {
        $fixture = createPhpFixture('
namespace App\\Test;

use function foo\\bar;
use const foo\\BAZ;
use App\\Real\\Thing;

class UseCheck
{
    public function check(Thing $thing): void
    {
    }
}');
        $result = investigatorAnalyzer()->analyze($fixture)->result();
        expect($result->hasUse('Thing'))->toBeTrue();
        expect($result->getUse('Thing'))->toBe('App\\Real\\Thing');
        expect($result->hasUse('bar'))->toBeFalse();
        expect($result->hasUse('BAZ'))->toBeFalse();
        unlink($fixture);
    });

    it('resolves grouped use aliases', function (): void {
        $fixture = createPhpFixture('
namespace App\\Test;

use App\\Real\\{Thing, Other as O};

class GroupCheck
{
}
');
        $result = investigatorAnalyzer()->analyze($fixture)->result();
        expect($result->getUse('Thing'))->toBe('App\\Real\\Thing');
        expect($result->getUse('O'))->toBe('App\\Real\\Other');
        unlink($fixture);
    });
});
