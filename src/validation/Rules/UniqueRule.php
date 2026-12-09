<?php
namespace ALF\Validation\rules;

use ALF\database\Query;

class UniqueRule {
    public function validate(mixed $value, array $params, array $data, string $field) {
        // unique:table of unique:table,column
        $table = $params[0] ?? null;
        $column = $params[1] ?? $field;

        if (!$table) {
            return "The unique rule requires a table: unique:table,column";
        }

        $results = (new Query())->table($table)->where($column, $value)->limit(1)->get();
        return empty($results);
    }
}
