<?php
namespace ALF\Validation\Rules;

class ConfirmedRule {
    public function validate(mixed $value, array $params, array $data, string $field) {
        return ($data[$field . '_confirmation'] ?? null) === $value;
    }
}
