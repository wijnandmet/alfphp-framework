<?php
namespace ALF;

class Validation {

    private array $_errors = [];
    private array $_validated = [];

    protected function rules() {
        return [];
    }

    protected function authorise() {
        return true;
    }

    protected function table() {
        $class = (new \ReflectionClass($this))->getShortName();
        $name = preg_replace('/Validation$/', '', $class);
        if ($name === '' || $name === null) {
            return null;
        }
        $snake = strtolower((string) preg_replace('/(?<!^)[A-Z]/', '_$0', $name));

        return plural($snake);
    }

    public function execute(): array {
        if (!$this->authorise()) {
            throw new \Exception('Not authorised');
        }

        $data = Request::get('data') ?? [];

        foreach ($this->rules() as $field => $ruleString) {
            $value = $this->getValue($data, $field);

            if ($value === null && isset($_FILES[$field])) {
                $value = upload($field);
            }

            $rules = $this->resolveRouteParams($this->parseRules($ruleString));

            if ($this->isNullable($rules) && ($value === null || $value === '')) {
                $this->_validated[$field] = $value;
                continue;
            }

            $items = $this->isUploadList($value) ? $value : [$value];
            $failed = false;

            foreach ($items as $item) {
                foreach ($rules as $rule => $params) {
                    if ($rule === 'nullable') {
                        continue;
                    }

                    $passed = $this->runRule($rule, $item, $params, $data, $field);

                    if ($passed !== true) {
                        $message = is_string($passed) ? $passed : $this->message($rule, $field, $params);
                        $this->_errors[$field][] = $message;
                        $failed = true;
                        break;
                    }
                }
                if ($failed) {
                    break;
                }
            }

            $this->_validated[$field] = $value;
        }

        if (!empty($this->_errors)) {
            $back = $_SERVER['HTTP_REFERER'] ?? '/';
            redirect($back, ['errors' => $this->_errors] + $data)->send();
        }

        return $this->_validated;
    }

    public function errors(): array {
        return $this->_errors;
    }

    private function getValue(array $data, string $field) {
        $value = $data;
        foreach (explode('.', $field) as $key) {
            if (!is_array($value) || !array_key_exists($key, $value)) {
                return null;
            }
            $value = $value[$key];
        }
        return $value;
    }

    private function parseRules(string $ruleString): array {
        $rules = [];
        foreach (explode('|', $ruleString) as $rule) {
            $rule = trim($rule);
            if ($rule === '') {
                continue;
            }
            if (str_contains($rule, ':')) {
                [$name, $paramString] = explode(':', $rule, 2);
                $rules[trim($name)] = explode(',', $paramString);
            } else {
                $rules[$rule] = [];
            }
        }
        return $rules;
    }

    private function resolveRouteParams(array $rules): array {
        $routeParams = Request::get('routeParams') ?? [];
        foreach ($rules as $rule => $params) {
            foreach ($params as $i => $param) {
                if (is_string($param) && preg_match('/^\{(\w+)\}$/', $param, $m)) {
                    $rules[$rule][$i] = $routeParams[$m[1]] ?? null;
                }
            }
        }
        return $rules;
    }

    private function isNullable(array $rules): bool {
        return isset($rules['nullable']);
    }

    private function isUploadList(mixed $value): bool {
        if (!is_array($value) || $value === []) {
            return false;
        }
        foreach ($value as $item) {
            if (!$item instanceof \ALF\Upload) {
                return false;
            }
        }
        return true;
    }

    private function runRule(string $rule, mixed $value, array $params, array $data, string $field) {
        $studly = str_replace(' ', '', ucwords(str_replace(['-', '_'], ' ', $rule)));

        // custom rule from app/validations/rules (kan built-ins overschrijven)
        $customClass = '\\App\\Validations\\Rules\\' . $studly;
        if (class_exists($customClass)) {
            $instance = new $customClass;
            if (method_exists($instance, 'validate')) {
                return $instance->validate($value, $params, $data, $field);
            }
        }

        // built-in rule from the framework
        $frameworkClass = '\\ALF\\validation\\Rules\\' . $studly . 'Rule';
        if (class_exists($frameworkClass)) {
            $instance = new $frameworkClass;
            return $instance->validate($value, $params, $data, $field);
        }

        return "Unknown validation rule [{$rule}]";
    }

    private function message(string $rule, string $field, array $params): string {
        $displayField = lang('attributes.*.' . $field, $field);

        $table = $this->table();
        if ($table !== null) {
            $displayField = lang('attributes.' . $table . '.' . $field, $displayField);
        }

        $message = lang('validation.' . $rule, 'The ' . $displayField . ' field is invalid.');
        $message = str_replace(':field', $displayField, $message);

        if (in_array($rule, ['in', 'not_in'], true)) {
            $message = str_replace(':param1', implode(', ', $params), $message);
        } else {
            foreach ($params as $i => $param) {
                $message = str_replace(':param' . ($i + 1), is_array($param) ? implode(', ', $param) : $param, $message);
            }
        }

        return $message;
    }
}
