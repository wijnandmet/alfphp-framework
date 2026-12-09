<?php
namespace ALF\Validation\rules;

class ConfirmedRule {
    public function validate(mixed $value, array $params, array $data, string $field) {
        return ($data[$field . '_confirmation'] ?? null) === $value;
    }
}
