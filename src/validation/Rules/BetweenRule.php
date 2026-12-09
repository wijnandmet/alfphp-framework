<?php
namespace ALF\Validation\rules;

class BetweenRule {
    public function validate(mixed $value, array $params, array $data, string $field) {
        $min = new MinRule;
        $max = new MaxRule;
        return $min->validate($value, [$params[0] ?? 0], $data, $field)
            && $max->validate($value, [$params[1] ?? 0], $data, $field);
    }
}
