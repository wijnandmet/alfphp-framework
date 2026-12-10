<?php
namespace ALF\Toolman\Actions;

use ALF\Routes\Route;
use ALF\Toolman\ActionInterface;

class RouteCache implements ActionInterface {

    public function handle(...$args):void {
        if (!env('PRODUCTION')) {
            echo 'Route cache is only active when PRODUCTION=true.' . PHP_EOL;
            return;
        }

        try {
            $file = Route::cache();
            echo 'Route cache written to ' . $file . PHP_EOL;
        } catch (\Throwable $e) {
            echo 'Route cache failed: ' . $e->getMessage() . PHP_EOL;
        }
    }
}
