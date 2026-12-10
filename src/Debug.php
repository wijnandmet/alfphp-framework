<?php

namespace ALF;

class Debug
{
    private static bool $_started = false;
    private static float $_startTime = 0;
    private static array $_queries = [];
    private static array $_models = [];

    public static function enabled(): bool {
        return in_array(strtolower((string) env('DEBUGBAR')), ['1', 'true', 'yes', 'on'], true);
    }

    public static function start(): void {
        if (self::$_started) {
            return;
        }
        self::$_started = true;
        self::$_startTime = microtime(true);
    }

    public static function query(string $sql, array $params, float $duration, ?int $rows): void {
        if (!self::enabled()) {
            return;
        }
        self::$_queries[] = [
            'sql' => $sql,
            'params' => $params,
            'time' => $duration,
            'rows' => $rows,
        ];
    }

    public static function model(string $class, int $count = 1): void {
        if (!self::enabled()) {
            return;
        }
        self::$_models[$class] = (self::$_models[$class] ?? 0) + $count;
    }

    public static function inject($output): string {
        if (!self::enabled() || !is_string($output) || $output === '') {
            return (string) $output;
        }

        $bar = self::render();
        $pos = strripos($output, '</body>');

        if ($pos === false) {
            return $output . $bar;
        }

        return substr($output, 0, $pos) . $bar . substr($output, $pos);
    }

    private static function render(): string {
        $totalTime = self::$_startTime > 0 ? microtime(true) - self::$_startTime : 0;
        $queryTime = array_sum(array_column(self::$_queries, 'time'));
        $memory = memory_get_peak_usage(true) / 1024 / 1024;

        return view('debug/bar')
            ->with([
                'queries' => self::$_queries,
                'models' => self::$_models,
                'totalTime' => $totalTime,
                'queryTime' => $queryTime,
                'memory' => $memory,
                'method' => $_SERVER['REQUEST_METHOD'] ?? 'CLI',
                'uri' => $_SERVER['REQUEST_URI'] ?? '',
            ])
            ->render();
    }
}
