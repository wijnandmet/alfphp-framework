<?php
namespace ALF;

use \ALF\traits\InstanceObject;

class Request {
    use InstanceObject;

    private static $_vars = [];

    private function get($key) {
        return self::$_vars[$key];
    }

    private function set($key, $value) {
        self::$_vars[$key] = $value;
    }

    private function all() {
        return self::$_vars;
    }

    function __construct() {
        $this->set('url', trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '', '/'));
        if (!empty($_SERVER['QUERY_STRING'])) {
            parse_str($_SERVER['QUERY_STRING'], $queryArr);
        }
        $this->set('params', $queryArr ?? []);
        $method = $_SERVER['REQUEST_METHOD'];
        if ($method === 'POST' && isset($_POST['_method'])) {
            $method = strtoupper($_POST['_method']);
        }
        $this->set('method', $method);
        $this->set('domain', $_SERVER['SERVER_NAME']);
        $this->set('port', $_SERVER['SERVER_PORT']);
        $this->set('host', $_SERVER['HTTP_HOST']);
        $this->set('data', [...$_GET, ...$_POST]);
        $this->set('getData', $_GET);
        $this->set('postData', $_POST);
        $this->set('routeParams', []);

        if (PHP_SAPI !== 'cli' && in_array($method, ['GET', 'HEAD'], true)) {
            if (session_status() !== PHP_SESSION_ACTIVE) {
                session_start();
            }
            $_SESSION['_previous_url'] = $_SESSION['_current_url'] ?? null;
            $_SESSION['_current_url'] = $_SERVER['REQUEST_URI'] ?? '/';
        }
    }

    public function __serialize(): array
    {
        return $this->all();
    }
}