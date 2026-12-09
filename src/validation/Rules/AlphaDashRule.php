<?php
namespace ALF\Validation\rules;

class AlphaDashRule {
    public function validate(mixed $value, array $params, array $data, string $field) {
        return is_string($value) && preg_match('/^[a-zA-Z0-9_-]+$/', $value) === 1;
    }
}
