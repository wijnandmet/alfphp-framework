<?php

namespace ALF\Database;

use ALF\database\Query;

class Migrate extends Query
{
    public static function executeByUpgrade($query) {
        return (new static)->execute($query);
    }

    public static function executeByDowngrade($query) {
        return (new static)->execute($query);
    }
}