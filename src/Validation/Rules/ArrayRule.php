<?php
namespace ALF\Validation\Rules;

class ArrayRule {
    public function validate(mixed $value, array $params, array $data, string $field) {
        return is_array($value);
    }
}
