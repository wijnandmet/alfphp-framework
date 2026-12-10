<?php
namespace ALF\Validation\rules;

use ALF\Database\Query;

class UniqueRule {
    public function validate(mixed $value, array $params, array $data, string $field) {
        // unique:table of unique:table,column
        $table = $params[0] ?? null;
        $column = $params[1] ?? $field;

        if (!$table) {
            return "The unique rule requires a table: unique:table,column";
        }

        $ignore = $params[2] ?? null;
        $query = (new Query())->table($table)->where($column, $value);
        if ($ignore !== null && $ignore !== '') {
            $query->where('id', $ignore, '!=');
        }
        $results = $query->limit(1)->get();
        return empty($results);
    }
}
