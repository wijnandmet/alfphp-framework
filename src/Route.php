<?php
namespace ALF;

use ALF\App;
use ALF\traits\InstanceObject;

class Route {
    use InstanceObject;

    static $_routes = [];

    private function load() {
        $path = rtrim($_SERVER['DOCUMENT_ROOT'], DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'routes.php';
        require_once($path);

        $uri = '/' . Request::get('url');
        $method = Request::get('method');
        $routes = self::$_routes[$method] ?? [];

        if (isSet($routes[$uri])) {
            return App::load($routes[$uri]);
        }

        foreach ($routes as $route => $handler) {
            if (strpos($route, '{') === false) {
                continue;
            }

            $pattern = preg_replace('/\{(\w+)\}/', '(?P<$1>[^/]+)', $route);
            $pattern = '#^' . $pattern . '$#';

            if (preg_match($pattern, $uri, $matches)) {
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
                return App::load($handler, $params);
            }
        }

        $resource_path = rtrim($_SERVER['DOCUMENT_ROOT'],'/') . '/app/resources/' . trim($uri, '/');
        if (file_exists($resource_path)) {
            ob_clean();
            $content = file_get_contents($resource_path);
            echo $content;
            exit;
        }
		
        throw new \Exception('Route not found: ' . $uri);
    }

    private function get($uri, $controller, $method = null)
    {
        if ($method) {
            $controller = [$controller, $method];
        }
        self::$_routes['GET']['/' . trim($uri, '/')] = $controller;
    }

    private function post($uri, $controller, $method = null)
    {
        if ($method) {
            $controller = [$controller, $method];
        }
        self::$_routes['POST']['/' . trim($uri, '/')] = $controller;
    }

    private function resource($uri, $controller, $paramNames)
    {

    }
}