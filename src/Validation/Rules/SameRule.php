<?php
namespace ALF\Validation\Rules;

class SameRule {
    public function validate(mixed $value, array $params, array $data, string $field) {
        return ($data[$params[0]] ?? null) === $value;
    }
}
