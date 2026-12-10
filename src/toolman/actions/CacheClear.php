<?php
namespace ALF\Toolman\Actions;

use ALF\Routes\Route;
use ALF\View;
use ALF\Toolman\ActionInterface;

class CacheClear implements ActionInterface {

    public function handle(...$args):void {
        $cleared = [];

        if (Route::clearCache()) {
            $cleared[] = 'route cache';
        }

        $views = View::clearCache();
        if ($views > 0) {
            $cleared[] = $views . ' compiled template(s)';
        }

        if (empty($cleared)) {
            echo 'No caches found.' . PHP_EOL;
        } else {
            echo 'Cleared: ' . implode(', ', $cleared) . '.' . PHP_EOL;
        }
    }
}
