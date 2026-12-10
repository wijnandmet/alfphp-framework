<?php
namespace ALF\Validation\rules;

class MimesRule {
    public function validate(mixed $value, array $params, array $data, string $field) {
        if (!$value instanceof \ALF\Upload) {
            return false;
        }
        $extension = $value->extension();
        $mime = $value->mime();
        foreach ($params as $param) {
            $param = strtolower(trim($param));
            if ($param === $extension || $param === $mime) {
                return true;
            }
            // shorthand like 'jpg' moet ook matchen op 'jpeg'
            if ($param === 'jpg' && $extension === 'jpeg') {
                return true;
            }
            if ($param === 'jpeg' && $extension === 'jpg') {
                return true;
            }
        }
        return false;
    }
}
