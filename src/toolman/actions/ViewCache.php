<?php
namespace ALF\Toolman\Actions;

use ALF\View;
use ALF\Toolman\ActionInterface;

class ViewCache implements ActionInterface {

    public function handle(...$args):void {
        $count = View::warm();
        if ($count > 0) {
            echo 'Compiled ' . $count . ' template(s) to ' . View::cachePath() . PHP_EOL;
        }
    }
}
