<?php
namespace ALF\Validation\rules;

class BooleanRule {
    public function validate(mixed $value, array $params, array $data, string $field) {
        return in_array($value, [true, false, 0, 1, '0', '1'], true);
    }
}
