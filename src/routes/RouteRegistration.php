<?php
namespace ALF\Routes;

class RouteRegistration {

    private array $_targets;

    public function __construct(array $targets) {
        $this->_targets = $targets;
    }

    public function guard($guards) {
        foreach ($this->_targets as [$method, $uri]) {
            Route::addGuard($method, $uri, $guards);
        }
        return $this;
    }

    public function guards($guards) {
        return $this->guard($guards);
    }

    public function withoutCsrf() {
        foreach ($this->_targets as [$method, $uri]) {
            Route::exemptCsrf($method, $uri);
        }
        return $this;
    }
}
