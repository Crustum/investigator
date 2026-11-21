<?php
declare(strict_types=1);

namespace Crustum\Investigator\Debug;

use Closure;
use PhpParser\NodeAbstract;
use Throwable;

/**
 * Development-time logging, timing, and dumping for the analysis run.
 *
 * Output goes to the console directly; interactive prompt helpers are not
 * available in a CakePHP plugin.
 */
class Debug
{
    /**
     * @var int
     */
    public const LOG = 1;

    /**
     * @var int
     */
    public const VERBOSE = 2;

    /**
     * @var int
     */
    public const TRACE = 3;

    /**
     * @var bool
     */
    public static bool $dump = false;

    /**
     * @var bool
     */
    public static bool $throw = false;

    /**
     * @var int
     */
    public static int $logLevel = 0;

    /**
     * @var bool
     */
    public static bool $currentlyInterested = false;

    /**
     * @var string
     */
    public static string $ide = 'cursor';

    /**
     * @var int|null
     */
    protected static ?int $dumpTimes = null;

    /**
     * @var array<string, int>
     */
    protected static array $depths = [];

    /**
     * @var array<string, int>
     */
    protected static array $paths = [];

    /**
     * @var array<string, mixed>
     */
    protected static array $tracking = [];

    /**
     * @var array<string, int>
     */
    protected static array $count = [];

    /**
     * @var array<string, float>
     */
    protected static array $currentlyTiming = [];

    /**
     * @var array<string, list<float>>
     */
    protected static array $timings = [];

    /**
     * Start timing a label.
     *
     * @param string $label Timing label
     * @return \Closure Stop callback
     */
    public static function startTiming(string $label): Closure
    {
        self::$currentlyTiming[$label] = microtime(true);

        return fn() => self::stopTiming($label);
    }

    /**
     * Stop timing a label.
     *
     * @param string $label Timing label
     * @return void
     */
    public static function stopTiming(string $label): void
    {
        self::$timings[$label] ??= [];
        self::$timings[$label][] = microtime(true) - self::$currentlyTiming[$label];
    }

    /**
     * Print the collected timings and return them.
     *
     * @return array<string, array{count: int, total: float, average: float, minimum: float, maximum: float}>
     */
    public static function getTimings(): array
    {
        $timings = [];

        foreach (self::$timings as $label => $timing) {
            if ($timing === []) {
                continue;
            }

            $timings[$label] = [
                'count' => count($timing),
                'total' => array_sum($timing),
                'average' => array_sum($timing) / count($timing),
                'minimum' => min($timing),
                'maximum' => max($timing),
            ];
        }

        $rows = array_map(
            fn($label, $data): array => [
                $label,
                $data['count'],
                number_format($data['total'], 4),
                number_format($data['average'], 4),
                number_format($data['minimum'], 4),
                number_format($data['maximum'], 4),
            ],
            array_keys($timings),
            $timings,
        );

        self::renderTable(
            ['Label', 'Count', 'Total (s)', 'Average (s)', 'Min (s)', 'Max (s)'],
            $rows,
        );

        return $timings;
    }

    /**
     * Log an exception with a message.
     *
     * @param \Throwable $e Exception to log
     * @param string $message Message describing the failure
     * @param mixed $data Extra data
     * @param int $level Log level
     * @return void
     */
    public static function error(Throwable $e, string $message, mixed $data = null, int $level = self::LOG): void
    {
        self::log(
            static fn(): string => 'Error ' . $message . ' [' . $e->getMessage() . '] at ' . $e->getFile() . ':' . $e->getLine(),
            $data,
            $level,
        );
    }

    /**
     * Rethrow when throwing is enabled, otherwise run the fallback.
     *
     * @param \Throwable $e Exception to rethrow
     * @param callable $callback Fallback callback
     * @return mixed
     */
    public static function throwOr(Throwable $e, callable $callback): mixed
    {
        if (self::$throw) {
            throw $e;
        }

        return $callback();
    }

    /**
     * Write a debug line.
     *
     * $message and $data may be closures, which are only called if the log
     * level passes. Use that form when building the arguments costs anything.
     *
     * @param \Closure|mixed|string $message Message or closure producing it
     * @param mixed $data Extra data or closure producing it
     * @param int $level Log level
     * @return void
     */
    public static function log(mixed $message, mixed $data = null, int $level = self::LOG): void
    {
        if (self::$logLevel < $level) {
            return;
        }

        if ($message instanceof Closure) {
            $message = $message();
        }

        if ($data instanceof Closure) {
            $data = $data();
        }

        $indent = str_repeat('    ', self::depth());

        if (is_array($data) || is_object($data)) {
            $data = implode(
                PHP_EOL,
                array_map(
                    fn($line): string => $indent . $line,
                    explode(PHP_EOL, (string)json_encode($data, JSON_PRETTY_PRINT)),
                ),
            );
        }

        $formattedMessage = is_string($message) ? $message : (string)json_encode($message);

        if ($data) {
            $formattedMessage .= PHP_EOL . $data;
        }

        $backtrace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 2);

        echo $indent . '> ' . ($backtrace[1]['class'] ?? 'unknown') . ':' . ($backtrace[1]['line'] ?? 0) . PHP_EOL . $indent . $formattedMessage . PHP_EOL;
    }

    /**
     * Count a key.
     *
     * @param string $key Counter key
     * @return void
     */
    public static function count(string $key): void
    {
        self::$count[$key] ??= 0;
        self::$count[$key]++;
    }

    /**
     * Read the counters.
     *
     * @return array<string, int>
     */
    public static function getCounts(): array
    {
        asort(self::$count);

        return self::$count;
    }

    /**
     * Start tracking a path for depth indentation.
     *
     * @param string $path Path to track
     * @return void
     */
    public static function addPath(string $path): void
    {
        self::$paths[$path] = 0;
        self::$depths[$path] = 0;
    }

    /**
     * Stop tracking a path.
     *
     * @param string $path Path to stop tracking
     * @return void
     */
    public static function removePath(string $path): void
    {
        unset(self::$paths[$path]);
    }

    /**
     * Track a value under a key, keeping the newest entries.
     *
     * @param string $key Tracking key
     * @param mixed $value Value to track
     * @param int $keep Maximum entries to keep
     * @return void
     */
    public static function track(string $key, mixed $value, int $keep = 1): void
    {
        self::$tracking[$key] ??= [];
        self::$tracking[$key][] = $value;

        if (count(self::$tracking[$key]) > $keep) {
            array_shift(self::$tracking[$key]);
        }
    }

    /**
     * Read the tracked values.
     *
     * @return array<string, mixed>
     */
    public static function getTracked(): array
    {
        return self::$tracking;
    }

    /**
     * Read the active path.
     *
     * @return string|null
     */
    protected static function activePath(): ?string
    {
        return array_key_last(self::$paths);
    }

    /**
     * Read the depth of the active path.
     *
     * @return int
     */
    public static function depth(): int
    {
        $path = self::activePath();

        return $path === null ? 0 : (self::$depths[$path] ?? 0);
    }

    /**
     * Print the current memory usage and return it.
     *
     * @param bool $print Whether to print the usage
     * @return string
     */
    public static function reportMemoryUsage(bool $print = true): string
    {
        $memory = memory_get_usage(true);
        $memory = $memory / 1024 / 1024;
        $memory = round($memory, 2);
        $memory .= 'MB';

        if ($print) {
            echo 'Memory Usage: ' . $memory . PHP_EOL;
        }

        return $memory;
    }

    /**
     * Increase the depth of the active path.
     *
     * @return void
     */
    public static function increaseDepth(): void
    {
        $path = self::activePath();

        if (self::$logLevel < self::LOG || $path === null) {
            return;
        }

        self::$depths[$path] = (self::$depths[$path] ?? 0) + 1;
    }

    /**
     * Decrease the depth of the active path.
     *
     * @return void
     */
    public static function decreaseDepth(): void
    {
        $path = self::activePath();

        if (self::$logLevel < self::LOG || $path === null) {
            return;
        }

        self::$depths[$path] = max(0, (self::$depths[$path] ?? 0) - 1);
    }

    /**
     * Rethrow when throwing is enabled.
     *
     * @param \Throwable $e Exception to rethrow
     * @return void
     */
    public static function throw(Throwable $e): void
    {
        if (self::$throw) {
            throw $e;
        }
    }

    /**
     * Flag the current run as interesting for conditional dumps.
     *
     * @param bool $interested Whether the run is interesting
     * @return void
     */
    public static function interested(bool $interested = true): void
    {
        self::$currentlyInterested = $interested;
    }

    /**
     * Dump arguments while the dump budget lasts.
     *
     * @param int $times Dump budget
     * @param mixed ...$args Values to dump
     * @return void
     */
    public static function dumpTimes(int $times, mixed ...$args): void
    {
        self::$dumpTimes ??= $times;

        if (self::$dump) {
            if (self::$dumpTimes === 1) {
                foreach ($args as $arg) {
                    echo var_export($arg, true) . PHP_EOL;
                }

                exit(1);
            }

            foreach ($args as $arg) {
                echo var_export($arg, true) . PHP_EOL;
            }

            self::$dumpTimes--;
        }
    }

    /**
     * Dump arguments and open the location in the IDE.
     *
     * @param mixed ...$args Values to dump
     * @return void
     */
    public static function ddAndOpen(mixed ...$args): void
    {
        if (self::$dump) {
            $trace = debug_backtrace(limit: 1);
            $marker = ($trace[0]['file'] ?? 'unknown') . ':' . ($trace[0]['line'] ?? 0);

            array_unshift($args, 'DEBUG START: ' . $marker);
            $args[] = 'DEBUG END: ' . $marker;

            $command = match (self::$ide) {
                default => self::$ide . ' --goto --reuse-window ' . ($trace[0]['file'] ?? 'unknown') . ':' . ($trace[0]['line'] ?? 0),
            };

            exec($command);

            foreach ($args as $arg) {
                echo var_export($arg, true) . PHP_EOL;
            }

            exit(1);
        }
    }

    /**
     * Dump arguments when the run is interesting.
     *
     * @param mixed ...$args Values to dump
     * @return void
     */
    public static function dumpIfInterested(mixed ...$args): void
    {
        if (self::$dump && self::$currentlyInterested) {
            $trace = debug_backtrace(limit: 1);

            foreach (
                array_map(function ($a) {
                    if ($a instanceof NodeAbstract) {
                        $a->setAttribute('parent', null);
                    }

                    return $a;
                }, $args) as $arg
            ) {
                echo ($trace[0]['file'] ?? 'unknown') . ':' . ($trace[0]['line'] ?? 0) . ' ' . var_export($arg, true) . PHP_EOL;
            }

            echo PHP_EOL . str_repeat('-', 80) . PHP_EOL . PHP_EOL;
        }
    }

    /**
     * Dump arguments and stop when the run is interesting.
     *
     * @param mixed ...$args Values to dump
     * @return void
     */
    public static function ddIfInterested(mixed ...$args): void
    {
        if (self::$dump && self::$currentlyInterested) {
            $trace = debug_backtrace(limit: 1);

            foreach (
                array_map(function ($a) {
                    if ($a instanceof NodeAbstract) {
                        $a->setAttribute('parent', null);
                    }

                    return $a;
                }, $args) as $arg
            ) {
                echo ($trace[0]['file'] ?? 'unknown') . ':' . ($trace[0]['line'] ?? 0) . ' ' . var_export($arg, true) . PHP_EOL;
            }

            exit(1);
        }
    }

    /**
     * Read a backtrace trimmed to file and line.
     *
     * @param int $limit Maximum frames
     * @return list<array{file: string|null, line: int|null}>
     */
    public static function trace(int $limit = 10): array
    {
        return array_map(fn(array $t): array => [
            'file' => $t['file'] ?? null,
            'line' => $t['line'] ?? null,
        ], debug_backtrace(limit: $limit));
    }

    /**
     * Print a plain-text table of headers and rows.
     *
     * @param list<string> $headers Column headers
     * @param list<list<mixed>> $rows Table rows
     * @return void
     */
    protected static function renderTable(array $headers, array $rows): void
    {
        $widths = array_map(strlen(...), $headers);

        foreach ($rows as $row) {
            foreach ($row as $index => $cell) {
                $widths[$index] = max($widths[$index] ?? 0, strlen((string)$cell));
            }
        }

        $render = function (array $cells) use ($widths): void {
            $line = [];
            foreach ($cells as $index => $cell) {
                $line[] = str_pad((string)$cell, $widths[$index] ?? 0);
            }

            echo implode(' | ', $line) . PHP_EOL;
        };

        $render($headers);
        echo implode('-+-', array_map(fn(int $width): string => str_repeat('-', $width), $widths)) . PHP_EOL;

        foreach ($rows as $row) {
            $render($row);
        }
    }
}
