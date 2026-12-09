<?php
namespace ALF\Validation\rules;

class DifferentRule {
    public function validate(mixed $value, array $params, array $data, string $field) {
        return ($data[$params[0]] ?? null) !== $value;
    }
}
