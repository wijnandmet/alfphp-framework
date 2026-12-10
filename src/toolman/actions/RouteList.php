<?php
namespace ALF\Toolman\Actions;

use ALF\Routes\Route;
use ALF\Toolman\ActionInterface;

class RouteList implements ActionInterface {

    public function handle(...$args):void {
        $routes = Route::routes();
        $guards = Route::guards();

        if (empty($routes)) {
            echo 'No routes found.';
            return;
        }

        $rows = [];
        foreach ($routes as $method => $list) {
            foreach ($list as $uri => $handler) {
                if (is_array($handler)) {
                    $handler = $handler[0] . '@' . $handler[1];
                } elseif ($handler instanceof \Closure) {
                    $handler = 'Closure';
                }
                $guardList = $guards[$method][$uri] ?? [];
                if (!empty($guardList)) {
                    $guardNames = array_map(fn($g) => (new \ReflectionClass($g))->getShortName(), $guardList);
                    $handler .= '  [' . implode(', ', $guardNames) . ']';
                }
                $rows[] = [$method, $uri, $handler];
            }
        }

        $fallback = Route::getFallback();
        if ($fallback !== null) {
            $handler = is_array($fallback) ? $fallback[0] . '@' . $fallback[1] : ($fallback instanceof \Closure ? 'Closure' : (string) $fallback);
            $guardList = $guards['FALLBACK']['FALLBACK'] ?? [];
            if (!empty($guardList)) {
                $guardNames = array_map(fn($g) => (new \ReflectionClass($g))->getShortName(), $guardList);
                $handler .= '  [' . implode(', ', $guardNames) . ']';
            }
            $rows[] = ['*', '*', $handler];
        }

        $methodWidth = max(array_map(fn($r) => strlen($r[0]), $rows));
        $uriWidth = max(array_map(fn($r) => strlen($r[1]), $rows));

        foreach ($rows as [$method, $uri, $handler]) {
            echo str_pad($method, $methodWidth) . '  ' . str_pad($uri, $uriWidth) . '  ' . $handler . PHP_EOL;
        }
    }
}
