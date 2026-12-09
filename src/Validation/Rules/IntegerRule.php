<?php
namespace ALF\Validation\Rules;

class IntegerRule {
    public function validate(mixed $value, array $params, array $data, string $field) {
        return filter_var($value, FILTER_VALIDATE_INT) !== false;
    }
}
