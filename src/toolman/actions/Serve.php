<?php
namespace ALF\Toolman\Actions;

use ALF\Toolman\ActionInterface;

class Serve implements ActionInterface {

    public function handle(...$args):void {
        shell_exec('php -S localhost:8001 router.php');
    }
}