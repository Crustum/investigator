<?php
declare(strict_types=1);

use Cake\View\View as CakeView;
use Crustum\InertiaCakephp\Page\Page;
use Crustum\Investigator\Type\ClassType;
use Crustum\Investigator\Type\Entity\InertiaRender;
use Crustum\Investigator\Type\Entity\View;
use Crustum\Investigator\Type\Type;
use Crustum\Investigator\Type\UnionType;

describe('View', function (): void {
    it('properly initializes parent ClassType value', function (): void {
        $view = new View('welcome', Type::array([]));

        expect($view->resolved())->toBe(CakeView::class);
    });

    it('returns custom id based on view name and data', function (): void {
        $view = new View('welcome', Type::array([]));

        expect($view->id())->toBe('welcome::' . Type::array([])->id());
    });

    it('works correctly with Type::union', function (): void {
        $view = new View('welcome', Type::array([]));
        $classType = new ClassType('App\\Model\\Entity\\User');

        $union = Type::union($view, $classType);

        expect($union)->toBeInstanceOf(UnionType::class);
    });
});

describe('InertiaRender', function (): void {
    it('properly initializes parent ClassType value', function (): void {
        $inertia = new InertiaRender('Dashboard', Type::array([]));

        expect($inertia->resolved())->toBe(Page::class);
    });

    it('returns custom id based on view name and data', function (): void {
        $inertia = new InertiaRender('Dashboard', Type::array([]));

        expect($inertia->id())->toBe('Dashboard::' . Type::array([])->id());
    });

    it('works correctly with Type::union', function (): void {
        $inertia = new InertiaRender('Dashboard', Type::array([]));
        $classType = new ClassType('App\\Model\\Entity\\User');

        $union = Type::union($inertia, $classType);

        expect($union)->toBeInstanceOf(UnionType::class);
    });
});
