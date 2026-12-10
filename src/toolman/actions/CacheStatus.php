<?php
namespace ALF\Toolman\Actions;

use ALF\Routes\Route;
use ALF\View;
use ALF\Toolman\ActionInterface;

class CacheStatus implements ActionInterface {

    public function handle(...$args):void {
        $production = (bool) env('PRODUCTION');

        echo 'PRODUCTION=' . ($production ? 'true' : 'false') . PHP_EOL;

        $routeCache = Route::cachePath();
        $routeCacheExists = file_exists($routeCache);
        if ($production && $routeCacheExists) {
            $age = time() - filemtime($routeCache);
            echo 'Route cache : ON  (' . $routeCache . ', ' . self::humanAge($age) . ' oud)' . PHP_EOL;
        } elseif ($routeCacheExists) {
            echo 'Route cache : OFF (PRODUCTION=false, stale file aanwezig)' . PHP_EOL;
        } else {
            echo 'Route cache : OFF (geen ' . $routeCache . ')' . PHP_EOL;
        }

        $twigDir = View::cachePath();
        $count = 0;
        if (is_dir($twigDir)) {
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($twigDir, \FilesystemIterator::SKIP_DOTS)
            );
            foreach ($iterator as $file) {
                if ($file->isFile()) {
                    $count++;
                }
            }
        }

        if ($production) {
            echo 'View cache   : ON  (' . $count . ' compiled template(s) in ' . $twigDir . ')' . PHP_EOL;
        } else {
            echo 'View cache   : OFF (PRODUCTION=false' . ($count > 0 ? ', maar ' . $count . ' stale file(s) aanwezig' : '') . ')' . PHP_EOL;
        }
    }

    private static function humanAge(int $seconds): string {
        if ($seconds < 60) {
            return $seconds . 's';
        }
        if ($seconds < 3600) {
            return floor($seconds / 60) . 'm';
        }
        if ($seconds < 86400) {
            return floor($seconds / 3600) . 'h';
        }
        return floor($seconds / 86400) . 'd';
    }
}
