<?php
namespace ALF\Validation\rules;

class RequiredRule {
    public function validate(mixed $value, array $params, array $data, string $field) {
        if ($value === null) {
            return false;
        }
        if (is_string($value) && trim($value) === '') {
            return false;
        }
        if (is_array($value) && empty($value)) {
            return false;
        }
        return true;
    }
}
