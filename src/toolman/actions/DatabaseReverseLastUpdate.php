<?php
namespace ALF\Toolman\Actions;

use ALF\database\Query;
use ALF\toolman\ActionInterface;

class DatabaseReverseLastUpdate extends Query implements ActionInterface {

    public function handle(...$args):void {
        $path = getcwd() . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'databases' . DIRECTORY_SEPARATOR . 'updates';

        $batch = isset($args[0]) ? (int) $args[0] : null;

        if ($batch === null) {
            $statement = $this->execute('SELECT MAX(`batch`) AS `batch` FROM `migrations`', [], 'get');
            $row = $statement->fetch(\PDO::FETCH_ASSOC);
            $batch = $row ? (int) $row['batch'] : 0;
        }

        if ($batch < 1) {
            echo 'Nothing to reverse' . PHP_EOL;
            return;
        }

        $statement = $this->execute(
            'SELECT `migration` FROM `migrations` WHERE `batch` = ? ORDER BY `id` DESC',
            [$batch],
            'get'
        );
        $migrations = $statement->fetchAll(\PDO::FETCH_COLUMN);

        if (empty($migrations)) {
            echo "Nothing to reverse in batch {$batch}" . PHP_EOL;
            return;
        }

        foreach ($migrations as $name) {
            $file = $path . DIRECTORY_SEPARATOR . $name . '.php';

            if (!is_file($file)) {
                echo "Reversing: {$name} ... FAIL" . PHP_EOL . "  File not found: {$file}" . PHP_EOL;
                return;
            }

            $migration = require $file;

            if (is_object($migration) && method_exists($migration, 'down')) {
                $down = fn() => $migration->down();
            } else {
                $down = is_array($migration) ? ($migration['down'] ?? null) : null;
            }

            echo "Reversing: {$name} ... ";

            try {
                if (is_callable($down)) {
                    $down($this);
                } elseif (is_string($down)) {
                    $this->execute($down);
                } else {
                    throw new \RuntimeException('Update has no down() defined');
                }

                $this->execute('DELETE FROM `migrations` WHERE `migration` = ?', [$name]);

                echo 'DONE' . PHP_EOL;
            } catch (\Throwable $e) {
                echo 'FAIL' . PHP_EOL . '  ' . $e->getMessage() . PHP_EOL;
                return;
            }
        }

        echo "Reversed batch {$batch} successfully" . PHP_EOL;
    }
}
