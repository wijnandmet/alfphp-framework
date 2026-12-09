<?php
namespace ALF\Validation\Rules;

class UrlRule {
    public function validate(mixed $value, array $params, array $data, string $field) {
        return is_string($value) && filter_var($value, FILTER_VALIDATE_URL) !== false;
    }
}
