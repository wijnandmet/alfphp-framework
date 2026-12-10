<?php
namespace ALF\Routes;

use ALF\App;
use ALF\Guards\CsrfGuard;
use ALF\Request;
use ALF\Traits\InstanceObject;

class Route {
    use InstanceObject;

    static $_routes = [];
    static $_guards = [];
    static $_prefixStack = [];
    static $_guardStack = [];
    static $_fallback = null;
    static $_csrfExempt = [];

    public static function routes() {
        $root = PHP_SAPI === 'cli' ? getcwd() : $_SERVER['DOCUMENT_ROOT'];
        $path = rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'routes.php';
        require_once($path);
        return self::$_routes;
    }

    public static function guards() {
        self::routes();
        return self::$_guards;
    }

    public static function getFallback() {
        self::routes();
        return self::$_fallback;
    }

    private function load() {
        \ALF\Debug::start();
        $path = rtrim($_SERVER['DOCUMENT_ROOT'], DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'routes.php';
        require_once($path);

        $uri = '/' . Request::get('url');
        $method = Request::get('method');
        $routes = self::$_routes[$method] ?? [];

        if (isSet($routes[$uri])) {
            return \ALF\Debug::inject($this->dispatch($method, $uri, $routes[$uri]));
        }

        foreach ($routes as $route => $handler) {
            if (strpos($route, '{') === false) {
                continue;
            }

            $pattern = preg_replace('/\{(\w+)\}/', '(?P<$1>[^/]+)', $route);
            $pattern = '#^' . $pattern . '$#';

            if (preg_match($pattern, $uri, $matches)) {
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
                return \ALF\Debug::inject($this->dispatch($method, $route, $handler, $params));
            }
        }

        $resource_path = rtrim($_SERVER['DOCUMENT_ROOT'],'/') . '/app/resources/' . trim($uri, '/');
        if (file_exists($resource_path)) {
            ob_clean();
            $content = file_get_contents($resource_path);
            echo $content;
            exit;
        }

        if (self::$_fallback !== null) {
            return \ALF\Debug::inject($this->dispatch('FALLBACK', 'FALLBACK', self::$_fallback));
        }

        throw new \Exception('Route not found: ' . $uri);
    }

    private function dispatch($method, $routeKey, $handler, array $params = []) {
        Request::set('routeParams', $params);
        $guards = self::$_guards[$method][$routeKey] ?? [];

        if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)
            && !isset(self::$_csrfExempt[$method][$routeKey])
            && !in_array(CsrfGuard::class, $guards)) {
            array_unshift($guards, CsrfGuard::class);
        }

        $next = function() use ($handler, $params) {
            return App::load($handler, $params);
        };

        foreach (array_reverse($guards) as $guard) {
            $next = function() use ($guard, $next) {
                $instance = new $guard;
                return $instance->handle($next);
            };
        }

        return $next();
    }

    private static function get($uri, $controller, $method = null)
    {
        if ($method) {
            $controller = [$controller, $method];
        }
        $full = self::fullUri($uri);
        self::$_routes['GET'][$full] = $controller;
        self::$_guards['GET'][$full] = self::$_guardStack;
        return new RouteRegistration([['GET', $full]]);
    }

    private static function post($uri, $controller, $method = null)
    {
        if ($method) {
            $controller = [$controller, $method];
        }
        $full = self::fullUri($uri);
        self::$_routes['POST'][$full] = $controller;
        self::$_guards['POST'][$full] = self::$_guardStack;
        return new RouteRegistration([['POST', $full]]);
    }

    private static function delete($uri, $controller, $method = null)
    {
        if ($method) {
            $controller = [$controller, $method];
        }
        $full = self::fullUri($uri);
        self::$_routes['DELETE'][$full] = $controller;
        self::$_guards['DELETE'][$full] = self::$_guardStack;
        return new RouteRegistration([['DELETE', $full]]);
    }

    private static function resource($uri, $controller)
    {
        return self::registerResourceRoutes($uri, $controller, false);
    }

    private static function apiResource($uri, $controller)
    {
        return self::registerResourceRoutes($uri, $controller, true);
    }

    private static function registerResourceRoutes($uri, $controller, bool $api)
    {
        $uri = '/' . trim($uri, '/');
        $param = self::resourceParam($uri);
        $targets = [];

        $targets[] = ['GET', self::fullUri($uri)];
        $targets[] = ['GET', self::fullUri($uri . '/create')];
        $targets[] = ['POST', self::fullUri($uri . '/create')];
        $targets[] = ['GET', self::fullUri($uri . '/edit/{' . $param . '}')];
        $targets[] = ['POST', self::fullUri($uri . '/edit/{' . $param . '}')];
        $targets[] = ['GET', self::fullUri($uri . '/{' . $param . '}')];

        if ($api) {
            $targets[] = ['DELETE', self::fullUri($uri . '/{' . $param . '}')];
        } else {
            $targets[] = ['GET', self::fullUri($uri . '/delete/{' . $param . '}')];
        }

        self::get($uri, $controller, 'index');
        self::get($uri . '/create', $controller, 'create');
        self::post($uri . '/create', $controller, 'store');
        self::get($uri . '/edit/{' . $param . '}', $controller, 'edit');
        self::post($uri . '/edit/{' . $param . '}', $controller, 'update');
        self::get($uri . '/{' . $param . '}', $controller, 'show');

        if ($api) {
            self::delete($uri . '/{' . $param . '}', $controller, 'destroy');
        } else {
            self::get($uri . '/delete/{' . $param . '}', $controller, 'destroy');
        }

        return new RouteRegistration($targets);
    }

    private static function fallback($controller, $method = null)
    {
        if ($method) {
            $controller = [$controller, $method];
        }
        self::$_fallback = $controller;
        self::$_guards['FALLBACK']['FALLBACK'] = self::$_guardStack;
        return new RouteRegistration([['FALLBACK', 'FALLBACK']]);
    }

    private static function group(callable $callback) {
        return new RouteGroup($callback);
    }

    public static function pushPrefix(string $prefix) {
        self::$_prefixStack[] = $prefix;
    }

    public static function popPrefix() {
        array_pop(self::$_prefixStack);
    }

    public static function pushGuard($guard) {
        self::$_guardStack[] = $guard;
    }

    public static function popGuard() {
        array_pop(self::$_guardStack);
    }

    public static function addGuard($method, $uri, $guards) {
        if (!isset(self::$_guards[$method][$uri])) {
            self::$_guards[$method][$uri] = [];
        }
        self::$_guards[$method][$uri] = array_merge(
            self::$_guards[$method][$uri],
            (array) $guards
        );
    }

    public static function exemptCsrf($method, $uri) {
        self::$_csrfExempt[$method][$uri] = true;
    }

    private static function fullUri(string $uri): string {
        $uri = trim($uri, '/');
        $prefix = rtrim(implode('', self::$_prefixStack), '/');
        return '/' . trim($prefix . '/' . $uri, '/');
    }

    private static function resourceParam(string $uri): string
    {
        $segment = basename($uri);
        $segment = singular(str_replace(['-', ' '], '_', $segment));
        return strtolower($segment);
    }
}