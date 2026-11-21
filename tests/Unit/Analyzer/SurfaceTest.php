<?php
declare(strict_types=1);

use Crustum\Investigator\Analyzer\AnalyzedCache;
use Crustum\Investigator\Analyzer\Surface;

uses()->group('integration');

beforeEach(function (): void {
    AnalyzedCache::clear();
});

afterEach(function (): void {
    AnalyzedCache::clear();
});

/**
 * Analyze a file from an empty cache and hash what a dependent could see.
 */
function surfaceHashOf(string $path): string
{
    AnalyzedCache::clear();

    return Surface::hash(investigatorAnalyzer()->analyze($path)->analyzed());
}

function rewriteFixture(string $path, string $content): void
{
    file_put_contents($path, "<?php
declare(strict_types=1);\n\n" . $content);
}

const SURFACE_SUBJECT = '
namespace App\Surface;

class Subject
{
    public const KIND = "subject";

    public string $name = "subject";

    public function label(string $prefix): string
    {
        return $prefix.$this->name;
    }
}';

it('hashes the same source to the same surface', function (): void {
    $fixture = createPhpFixture(SURFACE_SUBJECT);

    expect(surfaceHashOf($fixture))->toBe(surfaceHashOf($fixture));

    unlink($fixture);
});

it('leaves the surface alone when only a method body changes', function (): void {
    $fixture = createPhpFixture(SURFACE_SUBJECT);

    $before = surfaceHashOf($fixture);

    rewriteFixture($fixture, str_replace(
        'return $prefix.$this->name;',
        'return $prefix.strtoupper($this->name);',
        SURFACE_SUBJECT,
    ));

    expect(surfaceHashOf($fixture))->toBe($before);

    unlink($fixture);
});

it('moves the surface when a public method is added', function (): void {
    $fixture = createPhpFixture(SURFACE_SUBJECT);

    $before = surfaceHashOf($fixture);

    rewriteFixture($fixture, str_replace(
        '    public function label(',
        "    public function extra(): int\n    {\n        return 1;\n    }\n\n    public function label(",
        SURFACE_SUBJECT,
    ));

    expect(surfaceHashOf($fixture))->not->toBe($before);

    unlink($fixture);
});

it('moves the surface when a return type changes', function (): void {
    $fixture = createPhpFixture(SURFACE_SUBJECT);

    $before = surfaceHashOf($fixture);

    rewriteFixture($fixture, str_replace(
        'public function label(string $prefix): string',
        'public function label(string $prefix): ?string',
        SURFACE_SUBJECT,
    ));

    expect(surfaceHashOf($fixture))->not->toBe($before);

    unlink($fixture);
});

it('moves the surface when an import changes what a name means', function (): void {
    $body = '
namespace App\\Surface;

use App\\Surface\\%s\\Marker;

class Importer
{
    public function stamp(Marker $marker): Marker
    {
        return $marker;
    }
}';

    $first = createPhpFixture(sprintf($body, 'One'));
    $second = createPhpFixture(sprintf($body, 'Two'));

    expect(surfaceHashOf($first))->not->toBe(surfaceHashOf($second));

    unlink($first);
    unlink($second);
});

it('separates two files that record nothing observable', function (): void {
    $first = createPhpFixture('
namespace App\Surface;

enum FirstKind: string
{
    case ALPHA = "alpha";
}');

    $second = createPhpFixture('
namespace App\Surface;

enum SecondKind: string
{
    case ALPHA = "alpha";
}');

    expect(surfaceHashOf($first))->not->toBe(surfaceHashOf($second));

    unlink($first);
    unlink($second);
});

it('moves the surface of an enum when a case changes', function (): void {
    $fixture = createPhpFixture('
namespace App\Surface;

enum Kind: string
{
    case ALPHA = "alpha";
}');

    $before = surfaceHashOf($fixture);

    rewriteFixture($fixture, '
namespace App\Surface;

enum Kind: string
{
    case ALPHA = "alpha";
    case BETA = "beta";
}');

    expect(surfaceHashOf($fixture))->not->toBe($before);

    unlink($fixture);
});

it('moves the surface when a member is marked to be left out', function (): void {
    $subject = '
namespace App\Surface;

use TestApp\Attributes\Ignore;

class Marked
{
    %s
    public string $name = "marked";

    %s
    public function label(): string
    {
        return "label";
    }
}';

    $plain = createPhpFixture(sprintf($subject, '', ''));
    $ignoredProperty = createPhpFixture(sprintf($subject, '#[Ignore]', ''));
    $ignoredMethod = createPhpFixture(sprintf($subject, '', '#[Ignore]'));

    $before = surfaceHashOf($plain);

    expect(surfaceHashOf($ignoredProperty))->not->toBe($before);
    expect(surfaceHashOf($ignoredMethod))->not->toBe($before);

    unlink($plain);
    unlink($ignoredProperty);
    unlink($ignoredMethod);
});
