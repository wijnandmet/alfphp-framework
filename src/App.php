<?php

namespace ALF;

use ALF\traits\InstanceObject;

class App
{
    use InstanceObject;

    private function load($method, array $routeParams = []) {
        // anonymous method
        if ($method instanceof \Closure) {
            $rf = new \ReflectionFunction($method);
            $parameters = $this->getParametersFromMethod($rf, $routeParams);

            return call_user_func_array($method, $parameters);
        } else if (is_array($method)) {
            $reflectionClass = new \ReflectionClass($method[0]);
            $rf = $reflectionClass->getMethod($method[1]);
            $parameters = $this->getParametersFromMethod($rf, $routeParams);

            return call_user_func_array([new $method[0], $method[1]], $parameters);
        } else {
            throw new \Exception('Could not load app-method');
        }
    }

    private function getParametersFromMethod(\ReflectionFunction|\ReflectionMethod $rf, array $routeParams = [])
    {
        $parameters = [];
        foreach ($rf->getParameters() as $parameter) {
            $name = $parameter->getName();
            $type = $parameter->getType();
            if ($parameter->hasType()) {
                $type = $parameter->getType()->getName();
            }

            $defaultValue = null;
            if ($parameter->isDefaultValueAvailable()) {
                $defaultValue = $parameter->getDefaultValue();
            }

            if ($type !== null && class_exists($type)) {
                if (isset($routeParams[$name]) && is_subclass_of($type, \ALF\database\Model::class)) {
                    $value = $this->resolveModelParameter($type, $routeParams[$name]);
                } else {
                    $value = new $type();
                }
            } else {
                $value = $defaultValue || $routeParams[$name] ?? null;
            }

            $parameters[$name] = $value;
        }

        return $parameters;
    }

    private function resolveModelParameter(string $modelClass, $id)
    {
        $results = (new \ALF\database\Query($modelClass))
            ->where('id', $id)
            ->limit(1)
            ->get();

        if (empty($results)) {
            throw new \Exception('Model not found: ' . $modelClass . ' with id ' . $id);
        }

        return $results[0];
    }
}