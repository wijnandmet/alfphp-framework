<?php
namespace ALF\Routes;

class RouteGroup {

    private $callback;
    private array $_prefixes = [];
    private array $_guards = [];
    private bool $_executed = false;

    public function __construct(callable $callback) {
        $this->callback = $callback;
    }

    public function prefix(string $prefix) {
        $this->_prefixes[] = $prefix;
        return $this;
    }

    public function guard($guards) {
        $this->_guards = array_merge($this->_guards, (array) $guards);
        return $this;
    }

    public function guards($guards) {
        return $this->guard($guards);
    }

    private function execute() {
        if ($this->_executed) {
            return;
        }
        $this->_executed = true;

        foreach ($this->_prefixes as $prefix) {
            Route::pushPrefix($prefix);
        }
        foreach ($this->_guards as $guard) {
            Route::pushGuard($guard);
        }

        try {
            ($this->callback)();
        } finally {
            foreach ($this->_prefixes as $prefix) {
                Route::popPrefix();
            }
            foreach ($this->_guards as $guard) {
                Route::popGuard();
            }
        }
    }

    public function __destruct() {
        $this->execute();
    }
}
