<?php
namespace ALF;

use ALF\Traits\InstanceObject;

class Languages {

    use InstanceObject;
    private function load() {
        // framework defaults (en) first, app languages override
        $this->loadDirectory(__DIR__ . DIRECTORY_SEPARATOR . 'languages' . DIRECTORY_SEPARATOR . 'en');
        $this->loadDirectory($_SERVER['DOCUMENT_ROOT'] . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'languages' . DIRECTORY_SEPARATOR . env('APP_BASE_LANG'));
    }

    private function loadDirectory(string $dir) {
        if (!is_dir($dir)) {
            return;
        }
        foreach (new \DirectoryIterator($dir) as $fileinfo) {
            if (!$fileinfo->isDot() && $fileinfo->isFile()) {
                $arr = include($fileinfo->getPathname());
                KeyValue::setArray('lang', array_flatten($arr));
            }
        }
    }
}
