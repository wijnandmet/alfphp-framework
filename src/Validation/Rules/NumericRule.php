<?php
namespace ALF\Validation\Rules;

class NumericRule {
    public function validate(mixed $value, array $params, array $data, string $field) {
        return is_numeric($value);
    }
}
