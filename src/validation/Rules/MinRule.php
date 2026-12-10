<?php
namespace ALF\Validation\rules;

class MinRule {
    public function validate(mixed $value, array $params, array $data, string $field) {
        $min = $params[0] ?? 0;
        if ($value instanceof \ALF\Upload) {
            return $value->sizeKb() >= $min;
        }
        if (is_numeric($value) && !is_string($value)) {
            return $value >= $min;
        }
        if (is_string($value)) {
            return mb_strlen($value) >= $min;
        }
        if (is_array($value)) {
            return count($value) >= $min;
        }
        return false;
    }
}
