<?php
namespace ALF\Validation\Rules;

class AlphaRule {
    public function validate(mixed $value, array $params, array $data, string $field) {
        return is_string($value) && preg_match('/^[a-zA-Z]+$/', $value) === 1;
    }
}
