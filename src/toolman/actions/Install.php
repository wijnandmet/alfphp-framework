<?php
namespace ALF\Toolman\Actions;

use ALF\toolman\ActionInterface;

class Install implements ActionInterface {

    public function handle(...$args):void {
        shell_exec('cd public && ln -s ../storage 2>&1');
        echo 'Installation is successful';
    }
}