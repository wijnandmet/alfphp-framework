<?php
namespace ALF\Toolman\Actions;

use ALF\database\Query;
use ALF\toolman\ActionInterface;

class Migrate extends Query implements ActionInterface {

    public function handle(...$args):void {
        $path = getcwd() . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'databases' . DIRECTORY_SEPARATOR . 'migrations';

        // 1. Zorg dat de migrations tabel bestaat
        $this->execute(
            'CREATE TABLE IF NOT EXISTS `migrations` (
                `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                `migration` VARCHAR(255) NOT NULL UNIQUE,
                `batch` INT NOT NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
        );

        $ran = [];
        $statement = $this->execute('SELECT `migration` FROM `migrations`', [], 'get');
        foreach ($statement->fetchAll(\PDO::FETCH_COLUMN) as $migration) {
            $ran[$migration] = true;
        }

        // 2. Loop door alle migratiebestanden
        $files = glob($path . DIRECTORY_SEPARATOR . '*.php') ?: [];
        sort($files);

        if (empty($files)) {
            echo 'Nothing to migrate' . PHP_EOL;
            return;
        }

        $batch = 1;
        $statement = $this->execute('SELECT MAX(`batch`) AS `batch` FROM `migrations`', [], 'get');
        if ($row = $statement->fetch(\PDO::FETCH_ASSOC)) {
            $batch = ((int) $row['batch']) + 1;
        }

        $number = 0;
        foreach ($files as $file) {
            $name = basename($file, '.php');

            if (isset($ran[$name])) {
                continue;
            }


            $number++;
            $migration = require $file;

            if (is_object($migration) && method_exists($migration, 'up')) {
                $up = fn() => $migration->up();
            } else {
                $up = is_array($migration) ? ($migration['up'] ?? null) : $migration;
            }

            echo "Migrating: {$name} ... ";

            try {
                if (is_callable($up)) {
                    $up($this);
                } elseif (is_string($up)) {
                    $this->execute($up);
                } else {
                    throw new \RuntimeException('Migration has no up() defined');
                }

                $this->execute(
                    'INSERT INTO `migrations` (`migration`, `batch`) VALUES (?, ?)',
                    [$name, $batch]
                );

                // 3. Toon per migratie de status, breek af bij een fout
                echo 'DONE' . PHP_EOL;
            } catch (\Throwable $e) {
                echo 'FAIL' . PHP_EOL . '  ' . $e->getMessage() . PHP_EOL;
                return;
            }
        }

        if ($number === 0) {
            echo 'Nothing to migrate' . PHP_EOL;
            return;
        }

        echo 'Migrated successfully' . PHP_EOL;
    }
}