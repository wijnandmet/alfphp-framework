<?php
namespace ALF\Validation\Rules;

class MaxRule {
    public function validate(mixed $value, array $params, array $data, string $field) {
        $max = $params[0] ?? 0;
        if (is_numeric($value) && !is_string($value)) {
            return $value <= $max;
        }
        if (is_string($value)) {
            return mb_strlen($value) <= $max;
        }
        if (is_array($value)) {
            return count($value) <= $max;
        }
        return false;
    }
}
