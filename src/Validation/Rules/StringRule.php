<?php
namespace ALF\Validation\Rules;

class StringRule {
    public function validate(mixed $value, array $params, array $data, string $field) {
        return is_string($value);
    }
}
