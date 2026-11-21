<?php
declare(strict_types=1);

use Crustum\Investigator\Analyzed\ClassLikeResult;
use Crustum\Investigator\Analyzer\AnalyzedCache;
use Crustum\Investigator\Type\ArrayType;
use Crustum\Investigator\Type\BoolType;
use Crustum\Investigator\Type\ClassType;
use Crustum\Investigator\Type\Contract\Type as TypeContract;
use Crustum\Investigator\Type\Entity\InertiaRender;
use Crustum\Investigator\Type\IntType;
use Crustum\Investigator\Type\StringType;
use Crustum\Investigator\Type\UnionType;
use TestApp\Model\Entity\User;

uses()->group('integration');

beforeEach(function (): void {
    AnalyzedCache::clear();
});

afterEach(function (): void {
    AnalyzedCache::clear();
});

function findInertiaRender(TypeContract $type): ?InertiaRender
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

describe('Inertia special prop types', function (): void {
    it('resolves Inertia::defer() to the callback return type', function (): void {
        $fixture = createPhpFixture('
namespace App;

use Crustum\\InertiaCakephp\\Inertia;
use TestApp\\Model\\Entity\\User;

class DashboardController
{
    public function index()
    {
        return Inertia::render(\'Dashboard\', [
            \'users\' => Inertia::defer(fn () => new User()),
        ]);
    }
}');

        $result = investigatorAnalyzer()->analyze($fixture)->result();

        expect($result)->toBeInstanceOf(ClassLikeResult::class);

        $render = findInertiaRender($result->getMethod('index')->returnType());

        expect($render)->not->toBeNull();
        expect($render->data->value['users'])->toBeInstanceOf(ClassType::class);
        expect($render->data->value['users']->value)->toBe(User::class);
        expect($render->data->value['users']->isOptional())->toBeTrue();

        unlink($fixture);
    });

    it('resolves Inertia::optional() to the callback return type marked optional', function (): void {
        $fixture = createPhpFixture('
namespace App;

use Crustum\\InertiaCakephp\\Inertia;

class DashboardController
{
    public function index()
    {
        return Inertia::render(\'Dashboard\', [
            \'name\' => Inertia::optional(fn () => \'hello\'),
        ]);
    }
}');

        $result = investigatorAnalyzer()->analyze($fixture)->result();

        $render = findInertiaRender($result->getMethod('index')->returnType());

        expect($render)->not->toBeNull();
        expect($render->data->value['name'])->toBeInstanceOf(StringType::class);
        expect($render->data->value['name']->isOptional())->toBeTrue();

        unlink($fixture);
    });

    it('resolves Inertia::lazy() to the callback return type marked optional', function (): void {
        $fixture = createPhpFixture('
namespace App;

use Crustum\\InertiaCakephp\\Inertia;

class DashboardController
{
    public function index()
    {
        return Inertia::render(\'Dashboard\', [
            \'count\' => Inertia::lazy(fn () => 42),
        ]);
    }
}');

        $result = investigatorAnalyzer()->analyze($fixture)->result();

        $render = findInertiaRender($result->getMethod('index')->returnType());

        expect($render)->not->toBeNull();
        expect($render->data->value['count'])->toBeInstanceOf(IntType::class);
        expect($render->data->value['count']->isOptional())->toBeTrue();

        unlink($fixture);
    });

    it('resolves Inertia::always() to the callback return type', function (): void {
        $fixture = createPhpFixture('
namespace App;

use Crustum\\InertiaCakephp\\Inertia;

class DashboardController
{
    public function index()
    {
        return Inertia::render(\'Dashboard\', [
            \'name\' => Inertia::always(fn () => \'hello\'),
        ]);
    }
}');

        $result = investigatorAnalyzer()->analyze($fixture)->result();

        $render = findInertiaRender($result->getMethod('index')->returnType());

        expect($render)->not->toBeNull();
        expect($render->data->value['name'])->toBeInstanceOf(StringType::class);
        expect($render->data->value['name']->isOptional())->toBeFalse();

        unlink($fixture);
    });

    it('does not make the original value optional', function (string $method): void {
        $fixture = createPhpFixture('
namespace App;

use Crustum\\InertiaCakephp\\Inertia;

class DashboardController
{
    public function index()
    {
        $flag = true;

        return Inertia::render("Dashboard", [
            "plain" => $flag,
            "wrapped" => Inertia::' . $method . '(fn () => $flag),
        ]);
    }
}');

        $result = investigatorAnalyzer()->analyze($fixture)->result();
        $render = findInertiaRender($result->getMethod('index')->returnType());

        expect($render)->not->toBeNull();
        expect($render->data->value['plain'])->toBeInstanceOf(BoolType::class);
        expect($render->data->value['plain']->isOptional())->toBeFalse();
        expect($render->data->value['wrapped'])->toBeInstanceOf(BoolType::class);
        expect($render->data->value['wrapped']->isOptional())->toBeTrue();

        unlink($fixture);
    })->with(['defer', 'optional', 'lazy']);

    it('resolves Inertia::merge() to the callback return type', function (): void {
        $fixture = createPhpFixture('
namespace App;

use Crustum\\InertiaCakephp\\Inertia;
use TestApp\\Model\\Entity\\User;

class DashboardController
{
    public function index()
    {
        return Inertia::render(\'Dashboard\', [
            \'users\' => Inertia::merge(fn () => new User()),
        ]);
    }
}');

        $result = investigatorAnalyzer()->analyze($fixture)->result();

        $render = findInertiaRender($result->getMethod('index')->returnType());

        expect($render)->not->toBeNull();
        expect($render->data->value['users'])->toBeInstanceOf(ClassType::class);
        expect($render->data->value['users']->value)->toBe(User::class);
        expect($render->data->value['users']->isOptional())->toBeFalse();

        unlink($fixture);
    });

    it('resolves Inertia::scroll() to the given value type', function (): void {
        $fixture = createPhpFixture('
namespace App;

use Crustum\\InertiaCakephp\\Inertia;

class DashboardController
{
    public function index()
    {
        return Inertia::render(\'Dashboard\', [
            \'names\' => Inertia::scroll([\'Ada\', \'Linus\']),
        ]);
    }
}');

        $result = investigatorAnalyzer()->analyze($fixture)->result();

        $render = findInertiaRender($result->getMethod('index')->returnType());

        expect($render)->not->toBeNull();
        expect($render->data->value['names'])->toBeInstanceOf(ArrayType::class);
        expect($render->data->value['names']->isOptional())->toBeFalse();

        unlink($fixture);
    });
});
