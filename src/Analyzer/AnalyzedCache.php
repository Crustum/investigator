<?php
declare(strict_types=1);

namespace Crustum\Investigator\Analyzer;

use Crustum\Investigator\Analysis\Scope;
use RuntimeException;
use Throwable;

/**
 * Caches analyzed files in memory with optional signed disk persistence.
 */
class AnalyzedCache
{
    /**
     * The shape of what gets written to disk. Bump it whenever a serialized
     * class changes, so an upgrade reads its own entries and not ones left by
     * a version whose objects would not unserialize cleanly. Bump it as well
     * when resolver behavior changes what entries hold, so warmed caches do
     * not keep serving answers from before the change.
     *
     * @var int
     */
    public const SCHEMA = 6;

    /**
     * @var array<string, \Crustum\Investigator\Analysis\Scope>
     */
    protected static array $cached = [];

    /**
     * @var array<string, int|null>
     */
    protected static array $fileTimes = [];

    /**
     * @var array<string, true>
     */
    protected static array $inProgress = [];

    /**
     * @var string|null
     */
    protected static ?string $cacheDirectory = null;

    /**
     * @var bool
     */
    protected static bool $persistToDisk = false;

    /**
     * Dependencies collected for each analysis currently on the stack. The
     * innermost frame belongs to the file being analyzed right now.
     *
     * @var list<array<string, true>>
     */
    protected static array $frames = [];

    /**
     * @var list<string>
     */
    protected static array $framePaths = [];

    /**
     * Whether each frame took part in a cycle, whether by giving up on a file
     * itself or by asking one that did.
     *
     * @var array<int, bool>
     */
    protected static array $frameTainted = [];

    /**
     * Whether each frame gave up on a file itself. Those are the files that
     * resolved something against nothing, so a second look starts there.
     *
     * @var array<int, bool>
     */
    protected static array $frameBailed = [];

    /**
     * Index of the outermost frame taking part in an unresolved cycle.
     *
     * @var int|null
     */
    protected static ?int $cycleFloor = null;

    /**
     * @var list<array{path: string, scope: \Crustum\Investigator\Analysis\Scope, mtime: int, bailed: bool}>
     */
    protected static array $deferred = [];

    /**
     * Members of cycles that have just closed. Each was analyzed while another
     * member was still open, so part of its work was resolved against nothing,
     * either its own or that of a file it asked.
     *
     * @var list<array{path: string, bailed: bool}>
     */
    protected static array $settled = [];

    /**
     * Every file each analyzed path depends on, directly or otherwise. Stored
     * as a closure rather than direct edges so a cache entry can be validated
     * by stat'ing a flat list, without walking the graph.
     *
     * @var array<string, array<string, true>>
     */
    protected static array $dependencies = [];

    /**
     * @var array<string, int|null>
     */
    protected static array $modifiedTimes = [];

    /**
     * The surface hash of each path seen this run, whether it was analyzed or
     * read back from disk.
     *
     * @var array<string, string>
     */
    protected static array $surfaces = [];

    /**
     * How to find out what a file's surface is now. Only the analyzer can run
     * one, so it hands the lookup in.
     *
     * @var callable(string): string|null
     */
    protected static $surfaceResolver;

    /**
     * The record written beside each entry: its own time and surface, and the
     * files it reached with the surface each of them had at the time.
     *
     * @var array<string, array{schema: int, mtime: int, surface: string, dependencies: list<array{path: string, mtime: int, surface: string|null}>}|false>
     */
    protected static array $records = [];

    /**
     * Whether each path's entry still holds, worked out once per run.
     *
     * @var array<string, bool>
     */
    protected static array $current = [];

    /**
     * @var bool
     */
    protected static bool $fileTimesFrozen = false;

    /**
     * @var string|null
     */
    protected static ?string $key = null;

    /**
     * Set the key disk records are signed with.
     *
     * @param string $key Signing key
     * @return void
     */
    public static function setKey(string $key): void
    {
        static::$key = $key;
    }

    /**
     * Record that the analysis in progress reached the given path.
     *
     * Only the files a file reaches itself are recorded. What those files
     * reached in turn is their own business: an entry is validated against the
     * surface of each file it names, and a change further down the graph only
     * matters here if it moved one of those surfaces.
     *
     * @param string $path Reached path
     * @return void
     */
    public static function addDependency(string $path): void
    {
        if (static::$frames === []) {
            return;
        }

        static::$frames[array_key_last(static::$frames)][$path] = true;
    }

    /**
     * Open a dependency frame for the analysis of a path.
     *
     * @param string $path Path being analyzed
     * @return void
     */
    public static function beginAnalysis(string $path): void
    {
        static::$frames[] = [];
        static::$framePaths[] = $path;
        static::$frameTainted[] = false;
        static::$frameBailed[] = false;
    }

    /**
     * Record that the analysis in progress gave up on a file that is already
     * being analyzed further up the stack.
     *
     * Everything between that file and here is mutually dependent, so none of
     * it can be cached until the outermost member finishes and the full closure
     * is known. The file should always be on the stack, since that is what
     * makes it in progress; the fallback keeps the dependency list complete
     * even when it is not found there.
     *
     * @param string $path Path given up on
     * @return void
     */
    public static function noteCycle(string $path): void
    {
        if (static::$frames === []) {
            return;
        }

        $lastTainted = count(static::$frameTainted) - 1;

        if ($lastTainted >= 0) {
            static::$frameTainted[$lastTainted] = true;
            static::$frameBailed[$lastTainted] = true;
        }

        $root = array_search($path, static::$framePaths, true);

        if ($root === false) {
            $root = 0;
        }

        static::$cycleFloor = static::$cycleFloor === null
            ? $root
            : min(static::$cycleFloor, $root);
    }

    /**
     * Close the analysis of a path and keep the files it reached.
     *
     * The caller already recorded this path where it asked for it, and the
     * path does not inherit what it reached.
     *
     * @param string $path Path analyzed
     * @return void
     */
    public static function endAnalysis(string $path): void
    {
        if (static::$frames === []) {
            return;
        }

        $index = array_key_last(static::$frames);

        $dependencies = array_pop(static::$frames);
        $tainted = array_pop(static::$frameTainted);
        array_pop(static::$frameBailed);
        array_pop(static::$framePaths);

        unset($dependencies[$path]);

        static::$dependencies[$path] = $dependencies;

        if ($tainted && static::$frames !== []) {
            $lastTainted = count(static::$frameTainted) - 1;

            if ($lastTainted >= 0) {
                static::$frameTainted[$lastTainted] = true;
            }
        }

        if ($index === static::$cycleFloor) {
            static::$cycleFloor = null;
            static::flushDeferred();
        }
    }

    /**
     * Write out the entries held back while a cycle was open.
     *
     * Each of them reached a file that was still being analyzed, so each is
     * listed for another look once the cycle has closed. Their own edges are
     * complete: a file is recorded as reached before the analysis discovers it
     * cannot be finished.
     *
     * @return void
     */
    protected static function flushDeferred(): void
    {
        $deferred = static::$deferred;
        static::$deferred = [];

        foreach ($deferred as $entry) {
            static::$settled[] = ['path' => $entry['path'], 'bailed' => $entry['bailed']];

            if (static::$persistToDisk) {
                static::persistToDisk(
                    $entry['path'],
                    $entry['scope'],
                    $entry['mtime'],
                    static::$dependencies[$entry['path']] ?? [],
                );
            }
        }
    }

    /**
     * Hand back the members of any cycle that has closed since this was last
     * called, and forget them. Each says whether it gave up on a file itself.
     *
     * @return list<array{path: string, bailed: bool}>
     */
    public static function takeSettled(): array
    {
        $settled = static::$settled;
        static::$settled = [];

        return $settled;
    }

    /**
     * Look up each file's modification time once and reuse it, instead of
     * stat'ing on every cache lookup.
     *
     * Off by default. Only turn it on when files cannot change while the
     * process runs, such as in a one-shot command. With it on, editing a file
     * mid-run will not invalidate its cache entry.
     *
     * @param bool $frozen Whether to freeze modification times
     * @return void
     */
    public static function freezeFileTimes(bool $frozen = true): void
    {
        static::$fileTimesFrozen = $frozen;

        if (!$frozen) {
            static::$modifiedTimes = [];
        }
    }

    /**
     * Read the modification time of a path.
     *
     * @param string $path Path to stat
     * @return int|null
     */
    protected static function modifiedTime(string $path): ?int
    {
        if (static::$fileTimesFrozen && array_key_exists($path, static::$modifiedTimes)) {
            return static::$modifiedTimes[$path];
        }

        clearstatcache();

        if (!file_exists($path)) {
            return null;
        }

        $modifiedTime = filemtime($path);

        if ($modifiedTime === false) {
            return null;
        }

        if (static::$fileTimesFrozen) {
            static::$modifiedTimes[$path] = $modifiedTime;
        }

        return $modifiedTime;
    }

    /**
     * Set the directory disk entries are written to.
     *
     * @param string $directory Cache directory
     * @return void
     */
    public static function setCacheDirectory(string $directory): void
    {
        static::$cacheDirectory = $directory;

        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $gitIgnorePath = rtrim($directory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . '.gitignore';

        if (!file_exists($gitIgnorePath)) {
            file_put_contents($gitIgnorePath, "*\n!.gitignore\n");
        }
    }

    /**
     * Persist entries to disk.
     *
     * @return void
     * @throws \RuntimeException When no cache directory is set
     */
    public static function enable(): void
    {
        if (static::$cacheDirectory === null) {
            throw new RuntimeException('Cache directory must be set before enabling disk cache. Call setCacheDirectory() first.');
        }

        static::$persistToDisk = true;
    }

    /**
     * Stop persisting entries to disk.
     *
     * @return void
     */
    public static function disable(): void
    {
        static::$persistToDisk = false;
    }

    /**
     * Persist entries to disk under the given directory.
     *
     * @param string $directory Cache directory
     * @return void
     */
    public static function enableDiskCache(string $directory): void
    {
        static::setCacheDirectory($directory);
        static::enable();
    }

    /**
     * Cache an analyzed scope, deferring the write while its cycle is open.
     *
     * @param string $path Analyzed path
     * @param \Crustum\Investigator\Analysis\Scope $analyzed Analyzed scope
     * @return void
     */
    public static function add(string $path, Scope $analyzed): void
    {
        $mtime = static::modifiedTime($path);

        static::$cached[$path] = $analyzed;
        static::$fileTimes[$path] = $mtime;
        unset(static::$inProgress[$path]);

        if ($mtime === null) {
            return;
        }

        if (static::$cycleFloor !== null && (static::$frameTainted[array_key_last(static::$frameTainted)] ?? false)) {
            static::$deferred[] = [
                'path' => $path,
                'scope' => $analyzed,
                'mtime' => $mtime,
                'bailed' => static::$frameBailed[array_key_last(static::$frameBailed)] ?? false,
            ];

            return;
        }

        if (static::$persistToDisk) {
            static::persistToDisk($path, $analyzed, $mtime, static::pendingDependencies($path));
        }
    }

    /**
     * List the files a path reached, as recorded when it was analyzed.
     *
     * @param string $path Analyzed path
     * @return list<string>
     */
    public static function dependenciesOf(string $path): array
    {
        return array_keys(static::$dependencies[$path] ?? []);
    }

    /**
     * Hand over the lookup for a file's current surface to the analyzer.
     *
     * @param (callable(string): ?string)|null $resolver Surface resolver
     * @return void
     */
    public static function resolveSurfaceUsing(?callable $resolver): void
    {
        static::$surfaceResolver = $resolver;
    }

    /**
     * Read the hash of what dependents can see of a path.
     *
     * Reading the record beats hashing an entry that was loaded from disk, so
     * the record is written beside the entry for exactly that reason. An
     * untouched entry answers from memory; anything else is read from the
     * small file written beside it.
     *
     * @param string $path Analyzed path
     * @return string|null
     */
    public static function surfaceHash(string $path): ?string
    {
        if (isset(static::$surfaces[$path])) {
            return static::$surfaces[$path];
        }

        $record = static::readRecord($path);

        if ($record !== null) {
            return static::$surfaces[$path] = $record['surface'];
        }

        if (isset(static::$cached[$path])) {
            return static::$surfaces[$path] = Surface::hash(static::$cached[$path]);
        }

        return null;
    }

    /**
     * Whether the stored entry for a path still describes the source.
     *
     * True when the file has not changed and nothing it reached has changed in
     * a way its dependents could see. Worked out from the records alone, so an
     * unchanged file costs a few small reads rather than unserializing a graph.
     * Recorded graphs contain cycles; while a path is being decided it counts
     * as holding, since every member is also checked on its own terms and a
     * member that moved is caught there.
     *
     * @param string $path Analyzed path
     * @return bool
     */
    public static function isCurrent(string $path): bool
    {
        if (array_key_exists($path, static::$current)) {
            return static::$current[$path];
        }

        static::$current[$path] = true;

        return static::$current[$path] = static::decide($path);
    }

    /**
     * Decide whether the stored entry for a path holds.
     *
     * @param string $path Analyzed path
     * @return bool
     */
    protected static function decide(string $path): bool
    {
        $record = static::readRecord($path);

        if ($record === null) {
            return false;
        }

        if (static::modifiedTime($path) !== $record['mtime']) {
            return false;
        }

        foreach ($record['dependencies'] as $dependency) {
            if (!static::dependencyStillHolds($dependency)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Read the cached scope for a path, from memory or disk.
     *
     * @param string $path Analyzed path
     * @return \Crustum\Investigator\Analysis\Scope|null
     */
    public static function get(string $path): ?Scope
    {
        $currentModifiedTime = static::modifiedTime($path);

        if ($currentModifiedTime === null) {
            return null;
        }

        return static::tryFromMemory($path, $currentModifiedTime)
            ?? static::tryFromDisk($path, $currentModifiedTime);
    }

    /**
     * Read the cached scope for a path from memory.
     *
     * @param string $path Analyzed path
     * @param int $currentModifiedTime Current modification time
     * @return \Crustum\Investigator\Analysis\Scope|null
     */
    protected static function tryFromMemory(string $path, int $currentModifiedTime): ?Scope
    {
        if (!isset(static::$cached[$path])) {
            return null;
        }

        $cachedModifiedTime = static::$fileTimes[$path] ?? null;

        if ($cachedModifiedTime === $currentModifiedTime) {
            return static::$cached[$path];
        }

        static::invalidate($path);

        return null;
    }

    /**
     * Read the cached scope for a path from disk.
     *
     * @param string $path Analyzed path
     * @param int $currentModifiedTime Current modification time
     * @return \Crustum\Investigator\Analysis\Scope|null
     */
    protected static function tryFromDisk(string $path, int $currentModifiedTime): ?Scope
    {
        if (!static::$persistToDisk) {
            return null;
        }

        $cacheFile = static::getCacheFilePath($path);

        if (!file_exists($cacheFile)) {
            return null;
        }

        $serialized = static::getCacheFilePayload($cacheFile, $path);

        if ($serialized === null) {
            static::invalidate($path);

            return null;
        }

        try {
            $data = unserialize($serialized);
        } catch (Throwable) {
            static::invalidate($path);

            return null;
        }

        if (!is_array($data) || !isset($data['mtime'], $data['scope'])) {
            static::invalidate($path);

            return null;
        }

        if (($data['schema'] ?? null) !== static::SCHEMA) {
            static::invalidate($path);

            return null;
        }

        if ($data['mtime'] !== $currentModifiedTime) {
            static::invalidate($path);

            return null;
        }

        if (!static::isCurrent($path)) {
            static::invalidate($path);

            return null;
        }

        $record = static::readRecord($path);

        static::$dependencies[$path] = array_fill_keys(
            array_column($record['dependencies'] ?? [], 'path'),
            true,
        );

        $serialized = $data['scope'];
        unset($data);

        static::$cached[$path] = $serialized;
        static::$fileTimes[$path] = $currentModifiedTime;

        return static::$cached[$path];
    }

    /**
     * Whether a recorded dependency still shows the surface it showed when the
     * entry was written.
     *
     * An untouched file whose own dependencies are untouched cannot have moved,
     * so it needs nothing further. Anything else has to be analyzed to find out
     * whether the change reached its surface; if it did not, every entry that
     * named it still holds, which is the whole point. A file with no record of
     * its own has nothing underneath it to check, so its own bytes are the
     * whole answer.
     *
     * @param array{path: string, mtime: int|null, surface: string|null} $dependency Recorded dependency
     * @return bool
     */
    protected static function dependencyStillHolds(array $dependency): bool
    {
        $currentMtime = static::modifiedTime($dependency['path']);

        if ($currentMtime === null) {
            return false;
        }

        if ($currentMtime === $dependency['mtime']) {
            if (static::readRecord($dependency['path']) === null) {
                return true;
            }

            if (static::isCurrent($dependency['path'])) {
                return true;
            }
        }

        if ($dependency['surface'] === null) {
            return false;
        }

        return static::freshSurface($dependency['path']) === $dependency['surface'];
    }

    /**
     * Read the surface of a path as it is now, analyzing it if that is what it takes.
     *
     * @param string $path Analyzed path
     * @return string|null
     */
    protected static function freshSurface(string $path): ?string
    {
        if (isset(static::$cached[$path])) {
            return static::surfaceHash($path);
        }

        if (static::$surfaceResolver === null) {
            return null;
        }

        return (static::$surfaceResolver)($path);
    }

    /**
     * Read and verify a cache file payload.
     *
     * @param string $cacheFile Cache file path
     * @param string $path Analyzed path
     * @return string|null
     */
    protected static function getCacheFilePayload(string $cacheFile, string $path): ?string
    {
        $content = file_get_contents($cacheFile);

        if ($content === false) {
            static::invalidate($path);

            return null;
        }

        $serialized = static::verify($content);

        if ($serialized === null) {
            static::invalidate($path);
        }

        return $serialized;
    }

    /**
     * Forget the cached entry, record, and surfaces of a path.
     *
     * @param string $path Analyzed path
     * @return void
     */
    public static function invalidate(string $path): void
    {
        unset(
            static::$cached[$path],
            static::$fileTimes[$path],
            static::$surfaces[$path],
            static::$records[$path],
        );

        static::$current[$path] = false;

        if (static::$persistToDisk) {
            foreach ([static::getCacheFilePath($path), static::getRecordFilePath($path)] as $file) {
                if (file_exists($file)) {
                    unlink($file);
                }
            }
        }
    }

    /**
     * Forget every in-memory entry, frame, and surface.
     *
     * @return void
     */
    public static function clearMemory(): void
    {
        static::$cached = [];
        static::$fileTimes = [];
        static::$inProgress = [];
        static::$dependencies = [];
        static::$frames = [];
        static::$framePaths = [];
        static::$frameTainted = [];
        static::$frameBailed = [];
        static::$cycleFloor = null;
        static::$deferred = [];
        static::$settled = [];
        static::$modifiedTimes = [];
        static::$surfaces = [];
        static::$records = [];
        static::$current = [];
    }

    /**
     * Forget every in-memory entry and remove every disk entry.
     *
     * @return void
     */
    public static function clear(): void
    {
        static::clearMemory();

        if (static::$cacheDirectory && is_dir(static::$cacheDirectory)) {
            $files = [
                ...(glob(static::$cacheDirectory . '/*.cache') ?: []),
                ...(glob(static::$cacheDirectory . '/*.record') ?: []),
            ];

            foreach ($files as $file) {
                unlink($file);
            }
        }
    }

    /**
     * Flag a path as being analyzed.
     *
     * @param string $path Analyzed path
     * @return void
     */
    public static function inProgress(string $path): void
    {
        self::$inProgress[$path] = true;
    }

    /**
     * Whether a path is being analyzed.
     *
     * @param string $path Analyzed path
     * @return bool
     */
    public static function isInProgress(string $path): bool
    {
        return self::$inProgress[$path] ?? false;
    }

    /**
     * Read the dependency closure for a path that is being cached.
     *
     * Entries are written while their frame is still open, so the open frame
     * is the authoritative list.
     *
     * @param string $path Analyzed path
     * @return array<string, true>
     */
    protected static function pendingDependencies(string $path): array
    {
        $dependencies = static::$frames === []
            ? (static::$dependencies[$path] ?? [])
            : static::$frames[array_key_last(static::$frames)];

        unset($dependencies[$path]);

        return $dependencies;
    }

    /**
     * Write an entry and its record to disk.
     *
     * @param array<string, true> $dependencies Dependency closure
     * @param string $path Analyzed path
     * @param \Crustum\Investigator\Analysis\Scope $analyzed Analyzed scope
     * @param int $mtime Modification time
     * @return void
     */
    protected static function persistToDisk(string $path, Scope $analyzed, int $mtime, array $dependencies): void
    {
        if (!is_dir(static::$cacheDirectory)) {
            mkdir(static::$cacheDirectory, 0755, true);
        }

        $cacheFile = static::getCacheFilePath($path);

        $serialized = static::sign(serialize([
            'schema' => static::SCHEMA,
            'mtime' => $mtime,
            'scope' => $analyzed,
        ]));

        file_put_contents($cacheFile, $serialized);

        static::$surfaces[$path] = Surface::hash($analyzed);

        static::writeRecord($path, $mtime, $dependencies);
    }

    /**
     * Store what the entry has to be judged against: the file's own time and
     * surface, and every file it reached with the surface that file showed at
     * the time.
     *
     * A file reached while its own analysis was still open has no surface yet.
     * It is recorded without one, which makes anything naming it invalid as
     * soon as it changes. Those entries are analyzed again once the cycle
     * closes, and the record written then has the real surfaces.
     *
     * @param string $path Analyzed path
     * @param int $mtime Modification time
     * @param array<string, true> $dependencies Dependency closure
     * @return void
     */
    protected static function writeRecord(string $path, int $mtime, array $dependencies): void
    {
        $recorded = [];

        foreach (array_keys($dependencies) as $dependency) {
            $dependencyMtime = static::modifiedTime($dependency);

            if ($dependencyMtime === null) {
                continue;
            }

            $recorded[] = [
                'path' => $dependency,
                'mtime' => $dependencyMtime,
                'surface' => static::surfaceHash($dependency),
            ];
        }

        static::$records[$path] = [
            'schema' => static::SCHEMA,
            'mtime' => $mtime,
            'surface' => static::$surfaces[$path],
            'dependencies' => $recorded,
        ];

        static::$current[$path] = true;

        file_put_contents(
            static::getRecordFilePath($path),
            static::sign(serialize(static::$records[$path])),
        );
    }

    /**
     * Read the record written beside an entry.
     *
     * @return array{schema: int, mtime: int, surface: string, dependencies: list<array{path: string, mtime: int, surface: string|null}>}|null
     */
    protected static function readRecord(string $path): ?array
    {
        if (array_key_exists($path, static::$records)) {
            return static::$records[$path] ?: null;
        }

        if (!static::$persistToDisk) {
            return null;
        }

        $recordFile = static::getRecordFilePath($path);

        if (!file_exists($recordFile)) {
            static::$records[$path] = false;

            return null;
        }

        $content = file_get_contents($recordFile);

        if ($content === false) {
            static::$records[$path] = false;

            return null;
        }

        $serialized = static::verify($content);

        try {
            $record = $serialized === null ? null : unserialize($serialized);
        } catch (Throwable) {
            $record = null;
        }

        if (
            !is_array($record)
            || ($record['schema'] ?? null) !== static::SCHEMA
            || !isset($record['mtime'], $record['surface'], $record['dependencies'])
            || !is_int($record['mtime'])
            || !is_string($record['surface'])
            || !is_array($record['dependencies'])
        ) {
            static::$records[$path] = false;

            return null;
        }

        $dependencies = [];

        foreach ($record['dependencies'] as $dependency) {
            if (
                !is_array($dependency)
                || !isset($dependency['path'], $dependency['mtime'])
                || !is_string($dependency['path'])
                || !is_int($dependency['mtime'])
            ) {
                continue;
            }

            $surface = $dependency['surface'] ?? null;

            $dependencies[] = [
                'path' => $dependency['path'],
                'mtime' => $dependency['mtime'],
                'surface' => is_string($surface) ? $surface : null,
            ];
        }

        return static::$records[$path] = [
            'schema' => static::SCHEMA,
            'mtime' => $record['mtime'],
            'surface' => $record['surface'],
            'dependencies' => $dependencies,
        ];
    }

    /**
     * Sign a serialized payload, when a key is set.
     *
     * @param string $serialized Serialized payload
     * @return string
     */
    protected static function sign(string $serialized): string
    {
        if (!static::$key) {
            return $serialized;
        }

        return hash_hmac('sha256', $serialized, static::$key) . ':' . $serialized;
    }

    /**
     * Verify a signed payload.
     *
     * @param string $content File contents
     * @return string|null
     */
    protected static function verify(string $content): ?string
    {
        if (!static::$key) {
            return $content;
        }

        if (!str_contains($content, ':')) {
            return null;
        }

        [$signature, $serialized] = explode(':', $content, 2);

        return hash_equals($signature, hash_hmac('sha256', $serialized, static::$key))
            ? $serialized
            : null;
    }

    /**
     * Build the cache file path for an analyzed path.
     *
     * @param string $path Analyzed path
     * @return string
     */
    protected static function getCacheFilePath(string $path): string
    {
        return static::$cacheDirectory . '/' . md5($path) . '.cache';
    }

    /**
     * Build the record file path for an analyzed path.
     *
     * @param string $path Analyzed path
     * @return string
     */
    protected static function getRecordFilePath(string $path): string
    {
        return static::$cacheDirectory . '/' . md5($path) . '.record';
    }
}
