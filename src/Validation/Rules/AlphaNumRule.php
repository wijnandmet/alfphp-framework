<?php
namespace ALF\Validation\Rules;

class AlphaNumRule {
    public function validate(mixed $value, array $params, array $data, string $field) {
        return is_string($value) && preg_match('/^[a-zA-Z0-9]+$/', $value) === 1;
    }
}
