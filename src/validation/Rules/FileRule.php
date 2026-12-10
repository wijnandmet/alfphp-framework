<?php
namespace ALF\Validation\rules;

class FileRule {
    public function validate(mixed $value, array $params, array $data, string $field) {
        return $value instanceof \ALF\Upload && $value->ok();
    }
}
