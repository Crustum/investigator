<?php
declare(strict_types=1);

use Cake\Core\Container;
use Cake\Core\ContainerInterface;
use Crustum\Investigator\Analyzer\AnalyzedCache;
use Crustum\Investigator\Analyzer\Analyzer;
use Crustum\Investigator\InvestigatorPlugin;
use Crustum\Investigator\Reflector\Reflector;

/*
 * Pest bootstrap for the Investigator plugin.
 *
 * Suite layout follows the ported Pest suite (`tests/Unit`, `tests/Feature`).
 *
 * Container-bound helpers resolve engine services through the plugin's own
 * `services()` wirings, the same graph the host application gets.
 */

/**
 * Build the plugin container the way the host application receives it.
 *
 * @return \Cake\Core\ContainerInterface
 */
function investigatorContainer(): ContainerInterface
{
    $container = new Container();
    new InvestigatorPlugin()->services($container);

    // The trait resolves shared services through the container instead of a
    // global helper, so every engine class sees the same graph.
    Reflector::setContainer($container);

    return $container;
}

/**
 * Create a simple PHP file fixture for testing.
 *
 * @param string $content PHP code body (without opening tag)
 * @return string Absolute path of the temporary fixture file
 */
function createPhpFixture(string $content): string
{
    $tempFile = tempnam(sys_get_temp_dir(), 'investigator_fixture_');
    file_put_contents($tempFile, "<?php\n\n" . $content);

    return $tempFile;
}

/**
 * Create a test class fixture.
 *
 * @param string $className Class name for the fixture
 * @param string $content Class body
 * @return string Absolute path of the temporary fixture file
 */
function createTestClassFixture(string $className, string $content = ''): string
{
    return createPhpFixture("class {$className}\n{\n    {$content}\n}");
}

/**
 * Pass a value to a callback and return the value.
 *
 * Test-harness equivalent of the upstream `tap()` helper, used to configure
 * a fresh instance inline when registering it somewhere.
 *
 * @template T
 * @param T $value Value to tap into
 * @param callable(T): mixed $callback Configuration callback
 * @return T
 */
function tap(mixed $value, callable $callback): mixed
{
    $callback($value);

    return $value;
}

/**
 * Read the analyzer bound to the current test.
 *
 * The container is rebuilt for every test, so analyzer instances never leak
 * state — including settled-cycle state — between tests.
 *
 * @return \Crustum\Investigator\Analyzer\Analyzer
 */
function investigatorAnalyzer(): Analyzer
{
    $container = $GLOBALS['investigator_container'] ??= investigatorContainer();

    return $container->get(Analyzer::class);
}

/**
 * Read any service bound to the current test container.
 *
 * @param class-string $class Service class name.
 * @return mixed
 */
function investigator(string $class): mixed
{
    $container = $GLOBALS['investigator_container'] ??= investigatorContainer();

    return $container->get($class);
}

/**
 * Analyze a fixture file from `tests/TestApp`.
 *
 * @param string $path Fixture path relative to `tests/TestApp`
 * @return \Crustum\Investigator\Analyzer\Analyzer
 */
function analyzeFile(string $path): Analyzer
{
    return investigatorAnalyzer()->analyze(__DIR__ . '/TestApp/' . $path);
}

beforeEach(function (): void {
    $GLOBALS['investigator_container'] = investigatorContainer();

    AnalyzedCache::clear();
});

afterEach(function (): void {
    AnalyzedCache::clear();

    unset($GLOBALS['investigator_container']);
});
