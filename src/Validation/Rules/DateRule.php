<?php
namespace ALF\Validation\Rules;

class DateRule {
    public function validate(mixed $value, array $params, array $data, string $field) {
        if (!is_string($value) && !is_numeric($value)) {
            return false;
        }
        return strtotime((string) $value) !== false;
    }
}
