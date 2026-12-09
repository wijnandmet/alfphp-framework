<?php
namespace ALF\Toolman\Actions;

use ALF\toolman\ActionInterface;

class MakeDatabaseUpdate implements ActionInterface {

    public function handle(...$args):void {
        // make:database-update {table} {action} {extra_description}
        // bv: php toolman make:database-update users create
        //     php toolman make:database-update users alter add_column_active

        $table = $args[0] ?? null;
        $action = $args[1] ?? 'create';
        $description = implode('_', array_slice($args, 2));

        if (!$table) {
            echo 'Usage: php toolman make:database-update {table} {action} {extra_description}' . PHP_EOL;
            return;
        }

        $path = getcwd() . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'databases' . DIRECTORY_SEPARATOR . 'updates';

        if (!is_dir($path)) {
            mkdir($path, 0777, true);
        }

        $number = 1;
        foreach (glob($path . DIRECTORY_SEPARATOR . '*.php') ?: [] as $file) {
            if (preg_match('/^(\d+)_/', basename($file), $matches)) {
                $number = max($number, ((int) $matches[1]) + 1);
            }
        }

        $name = str_pad((string) $number, 7, '0', STR_PAD_LEFT)
            . '_' . $action . '_' . $table
            . ($description ? '_' . $description : '')
            . '.php';

        $class = '\\ALF\\Database\\Migrate';
        $content = <<<PHP
<?php

return new class
{
    /**
     * Run the updates.
     */
    public function up(): void
    {
        {$class}::executeByUpgrade("
            -- TODO: {$action} {$table}
        ");
    }

    /**
     * Reverse the updates.
     */
    public function down(): void
    {
        {$class}::executeByDowngrade("
            -- TODO: reverse {$action} {$table}
        ");
    }
};

PHP;

        file_put_contents($path . DIRECTORY_SEPARATOR . $name, $content);

        echo "Update created: app/databases/updates/{$name}" . PHP_EOL;
    }
}