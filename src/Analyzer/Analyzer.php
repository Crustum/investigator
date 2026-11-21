<?php
declare(strict_types=1);

namespace Crustum\Investigator\Analyzer;

use Crustum\Investigator\Analysis\Scope;
use Crustum\Investigator\Analyzed\ClassLikeResult;
use Crustum\Investigator\Analyzed\MethodResult;
use Crustum\Investigator\Debug\Debug;
use Crustum\Investigator\Parser\Parser;
use ReflectionClass;
use RuntimeException;

/**
 * Analyzes files, caching and settling the results.
 */
class Analyzer
{
    /**
     * @var \Crustum\Investigator\Analysis\Scope
     */
    protected Scope $analyzed;

    /**
     * @var int
     */
    protected int $analyzing = 0;

    /**
     * @var bool
     */
    protected bool $settling = false;

    /**
     * @param \Crustum\Investigator\Parser\Parser $parser Parser
     */
    public function __construct(
        protected Parser $parser,
    ) {
        AnalyzedCache::resolveSurfaceUsing(function (string $path): ?string {
            $analyzed = $this->analyze($path)->analyzed();

            return $analyzed instanceof Scope ? Surface::hash($analyzed) : null;
        });
    }

    /**
     * Analyze the file declaring a class.
     *
     * @param class-string $className Class name
     * @return static
     */
    public function analyzeClass(string $className): static
    {
        if (!class_exists($className)) {
            throw new RuntimeException('Class does not exist: ' . $className);
        }

        return $this->analyze(new ReflectionClass($className)->getFileName() ?: '');
    }

    /**
     * Analyze a path, returning the analyzer for chaining.
     *
     * @param string $path Analyzed path
     * @return static
     */
    public function analyze(string $path): static
    {
        if ($path === '') {
            Debug::log('No path provided to analyze.');

            $this->analyzed = new Scope();

            return $this;
        }

        AnalyzedCache::addDependency($path);

        $this->analyzing++;

        Debug::addPath($path);

        $cached = AnalyzedCache::get($path);

        if ($cached instanceof Scope) {
            Debug::log(static fn(): string => 'Using cached analysis: ' . static::shortPath($path));

            $this->analyzed = $cached;

            $this->analyzing--;

            return $this;
        }

        if (AnalyzedCache::isInProgress($path)) {
            AnalyzedCache::noteCycle($path);

            Debug::log(static fn(): string => 'Waiting for analysis to complete: ' . static::shortPath($path));

            $this->analyzed = new Scope();

            $this->analyzing--;

            return $this;
        }

        AnalyzedCache::inProgress($path);

        Debug::log(static fn(): string => 'Analyzing: ' . static::shortPath($path));

        AnalyzedCache::beginAnalysis($path);

        try {
            $analyzed = $this->parser->parse((string)file_get_contents($path), $path);

            foreach ($analyzed as $result) {
                if ($result->fullPath() === $path) {
                    $this->analyzed = $result;
                }

                AnalyzedCache::add($result->fullPath(), $result);
            }
        } finally {
            AnalyzedCache::endAnalysis($path);
        }

        $this->settle();

        Debug::removePath($path);

        $this->analyzing--;

        return $this;
    }

    /**
     * Analyze the members of a cycle again now that it has closed.
     *
     * Each of them ran while another member was still open, so wherever they
     * reached for one another they resolved against an empty scope, and which
     * member that was depends on where the analysis happened to start. Leaving
     * those answers in place would make the cache depend on visit order.
     *
     * Only the members that gave up on a file themselves are looked at to begin
     * with. A member that merely asked one of those is looked at when, and only
     * when, the answer it was given moved, which is what the surface hashes are
     * for. One member is analyzed at a time with the rest left in the cache, so
     * each sees a finished answer for everything it reaches.
     *
     * @return void
     */
    protected function settle(): void
    {
        if ($this->settling) {
            return;
        }

        $members = AnalyzedCache::takeSettled();

        if ($members === []) {
            return;
        }

        $mine = $this->analyzed ?? null;
        $this->settling = true;

        try {
            $this->settleMembers($members);
        } finally {
            AnalyzedCache::takeSettled();

            if ($mine instanceof Scope) {
                $this->analyzed = $mine;
            }
        }
    }

    /**
     * Settle cycle members until no member's surface moves anymore.
     *
     * @param list<array{path: string, bailed: bool}> $members Cycle members
     * @return void
     */
    protected function settleMembers(array $members): void
    {
        $waiting = [];

        foreach ($members as $member) {
            $waiting[$member['path']] = $member['bailed'];
        }

        $queue = array_keys(array_filter($waiting));

        while ($queue !== []) {
            $moved = [];

            foreach ($queue as $path) {
                unset($waiting[$path]);

                if ($this->reanalyze($path)) {
                    $moved[$path] = true;
                }
            }

            $queue = [];

            foreach ($waiting as $path => $bailed) {
                foreach (AnalyzedCache::dependenciesOf($path) as $dependency) {
                    if (isset($moved[$dependency])) {
                        $queue[] = $path;

                        break;
                    }
                }
            }
        }
    }

    /**
     * Analyze a path again, and say whether what dependents can see of it moved.
     *
     * @param string $path Analyzed path
     * @return bool
     */
    protected function reanalyze(string $path): bool
    {
        $before = AnalyzedCache::surfaceHash($path);

        AnalyzedCache::invalidate($path);

        Debug::log(static fn(): string => 'Re-analyzing settled cycle member: ' . static::shortPath($path));

        $this->analyze($path);

        return AnalyzedCache::surfaceHash($path) !== $before;
    }

    /**
     * Shorten a path for log lines.
     *
     * @param string $path Analyzed path
     * @return string
     */
    protected static function shortPath(string $path): string
    {
        return str_replace($_ENV['HOME'] ?? '', '~', $path);
    }

    /**
     * Read the analyzed scope, if any.
     *
     * @return \Crustum\Investigator\Analysis\Scope|null
     */
    public function analyzed(): ?Scope
    {
        return $this->analyzed ?? null;
    }

    /**
     * Read the analyzed result, if any.
     *
     * @return \Crustum\Investigator\Analyzed\ClassLikeResult|\Crustum\Investigator\Analyzed\MethodResult|null
     */
    public function result(): ClassLikeResult|MethodResult|null
    {
        return $this->analyzed()?->result();
    }
}
