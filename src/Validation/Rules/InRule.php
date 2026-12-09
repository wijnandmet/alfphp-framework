<?php
namespace ALF\Validation\Rules;

class InRule {
    public function validate(mixed $value, array $params, array $data, string $field) {
        return in_array($value, $params, true);
    }
}
