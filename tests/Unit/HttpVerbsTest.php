<?php
declare(strict_types=1);

use Crustum\Investigator\Analyzed\ClassLikeResult;
use Crustum\Investigator\Analyzer\AnalyzedCache;

uses()->group('unit');

beforeEach(function (): void {
    AnalyzedCache::clear();
});

afterEach(function (): void {
    AnalyzedCache::clear();
});

describe('http verbs', function (): void {
    it('records restrictive allowMethod verbs', function (): void {
        $fixture = createPhpFixture('
namespace App\\Test;

use Cake\\Http\\ServerRequest;

class VerbController
{
    public function edit(ServerRequest $request): void
    {
        $request->allowMethod(["post", "put"]);
    }
}');
        $result = investigatorAnalyzer()->analyze($fixture)->result();
        expect($result)->toBeInstanceOf(ClassLikeResult::class);
        $method = $result->getMethod('edit');
        expect($method->httpVerbs())->toBe(['post', 'put']);
        expect($method->hasRestrictiveHttpVerbs())->toBeTrue();
        unlink($fixture);
    });

    it('merges additive is verbs', function (): void {
        $fixture = createPhpFixture('
namespace App\\Test;

use Cake\\Http\\ServerRequest;

class VerbController
{
    public function view(ServerRequest $request): void
    {
        if ($request->is("post")) {
        }
    }
}');
        $result = investigatorAnalyzer()->analyze($fixture)->result();
        $method = $result->getMethod('view');
        expect($method->httpVerbs())->toBe(['post']);
        expect($method->hasRestrictiveHttpVerbs())->toBeFalse();
        unlink($fixture);
    });

    it('returns empty verbs when unconstrained', function (): void {
        $fixture = createPhpFixture('
namespace App\\Test;

class PlainController
{
    public function index(): void
    {
    }
}');
        $result = investigatorAnalyzer()->analyze($fixture)->result();
        $method = $result->getMethod('index');
        expect($method->httpVerbs())->toBe([]);
        unlink($fixture);
    });

    it('records allowMethod on getRequest() receivers', function (): void {
        $fixture = createPhpFixture('
namespace App\\Test;

class VerbController
{
    public function update(): void
    {
        $this->getRequest()->allowMethod(["put"]);
    }
}');
        $result = investigatorAnalyzer()->analyze($fixture)->result();
        $method = $result->getMethod('update');
        expect($method->httpVerbs())->toBe(['put']);
        expect($method->hasRestrictiveHttpVerbs())->toBeTrue();
        unlink($fixture);
    });

    it('records is() on getRequest() receivers', function (): void {
        $fixture = createPhpFixture('
namespace App\\Test;

class VerbController
{
    public function view(): void
    {
        if ($this->getRequest()->is("put")) {
        }
    }
}');
        $result = investigatorAnalyzer()->analyze($fixture)->result();
        $method = $result->getMethod('view');
        expect($method->httpVerbs())->toBe(['put']);
        expect($method->hasRestrictiveHttpVerbs())->toBeFalse();
        unlink($fixture);
    });
});
