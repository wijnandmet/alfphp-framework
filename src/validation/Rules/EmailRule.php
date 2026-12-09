<?php
namespace ALF\Validation\rules;

class EmailRule {
    public function validate(mixed $value, array $params, array $data, string $field) {
        return is_string($value) && filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
    }
}
