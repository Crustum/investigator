<?php
declare(strict_types=1);

use Crustum\Investigator\Analyzed\ClassLikeResult;
use Crustum\Investigator\Analyzer\AnalyzedCache;
use Crustum\Investigator\Type\ArrayShapeType;
use Crustum\Investigator\Type\Contract\Type as TypeContract;
use Crustum\Investigator\Type\Entity\InertiaRender;
use Crustum\Investigator\Type\MixedType;
use Crustum\Investigator\Type\StringType;
use Crustum\Investigator\Type\UnionType;

uses()->group('integration');

beforeEach(function (): void {
    AnalyzedCache::clear();
});

afterEach(function (): void {
    AnalyzedCache::clear();
});

function findMethodInertiaRender(TypeContract $type): ?InertiaRender
{
    if ($type instanceof InertiaRender) {
        return $type;
    }

    if ($type instanceof UnionType) {
        foreach ($type->types as $inner) {
            if ($inner instanceof InertiaRender) {
                return $inner;
            }
        }
    }

    return null;
}

describe('Inertia method calls', function (): void {
    it('resolves $this->inertia() to a render with analyzed props', function (): void {
        $fixture = createPhpFixture('
namespace App;

class DashboardController
{
    public function index()
    {
        return $this->inertia(\'Dashboard\', [
            \'name\' => \'Ada\',
            \'count\' => 42,
        ]);
    }
}');

        $result = investigatorAnalyzer()->analyze($fixture)->result();

        expect($result)->toBeInstanceOf(ClassLikeResult::class);

        $render = findMethodInertiaRender($result->getMethod('index')->returnType());

        expect($render)->not->toBeNull();
        expect($render->view)->toBe('Dashboard');
        expect($render->data->value['name'])->toBeInstanceOf(StringType::class);
        expect($render->data->value['name']->value)->toBe('Ada');
        expect($render->data->value['count']->value)->toBe(42);

        unlink($fixture);
    });

    it('defaults missing props to an open string shape', function (): void {
        $fixture = createPhpFixture('
namespace App;

class DashboardController
{
    public function index()
    {
        return $this->inertia(\'Dashboard\');
    }
}');

        $result = investigatorAnalyzer()->analyze($fixture)->result();
        $render = findMethodInertiaRender($result->getMethod('index')->returnType());

        expect($render)->not->toBeNull();
        expect($render->view)->toBe('Dashboard');
        expect($render->data)->toBeInstanceOf(ArrayShapeType::class);

        unlink($fixture);
    });

    it('resolves dynamic components to mixed without a render', function (): void {
        $fixture = createPhpFixture('
namespace App;

class DashboardController
{
    public function index(string $component)
    {
        return $this->inertia($component, []);
    }
}');

        $result = investigatorAnalyzer()->analyze($fixture)->result();
        $render = findMethodInertiaRender($result->getMethod('index')->returnType());

        expect($render)->toBeNull();
        expect($result->getMethod('index')->returnType())->toBeInstanceOf(MixedType::class);

        unlink($fixture);
    });

    it('records statement-style $this->inertia() calls on the method', function (): void {
        $fixture = createPhpFixture('
namespace App;

class DashboardController
{
    public function index(): void
    {
        $this->inertia(\'Dashboard\', [
            \'name\' => \'Ada\',
        ]);
    }
}');

        $result = investigatorAnalyzer()->analyze($fixture)->result();

        expect($result)->toBeInstanceOf(ClassLikeResult::class);

        $renders = $result->getMethod('index')->inertiaRenders();

        expect($renders)->toHaveCount(1);
        expect($renders[0])->toBeInstanceOf(InertiaRender::class);
        expect($renders[0]->view)->toBe('Dashboard');
        expect($renders[0]->data->value['name'])->toBeInstanceOf(StringType::class);
        expect(findMethodInertiaRender($result->getMethod('index')->returnType()))->toBeNull();

        unlink($fixture);
    });

    it('resolves bare $this->inertia() to mixed', function (): void {
        $fixture = createPhpFixture('
namespace App;

class DashboardController
{
    public function index()
    {
        return $this->inertia();
    }
}');

        $result = investigatorAnalyzer()->analyze($fixture)->result();

        expect(findMethodInertiaRender($result->getMethod('index')->returnType()))->toBeNull();

        unlink($fixture);
    });
});
