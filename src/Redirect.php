<?php
namespace ALF;

class Redirect {

    private ?string $_url;
    private array $_data = [];

    public function __construct($url = null, $data = []) {
        $this->_url = $url;
        $this->_data = $data;
    }

    public function back() {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $this->_url = $_SESSION['_previous_url']
            ?? $_SERVER['HTTP_REFERER']
            ?? '/';
        return $this;
    }

    public function with($data) {
        $this->_data = array_merge($this->_data, $data);
        return $this;
    }

    public function send() {
        if (!empty($this->_data)) {
            if (session_status() !== PHP_SESSION_ACTIVE) {
                session_start();
            }
            $_SESSION['__flash'] = array_merge($_SESSION['__flash'] ?? [], $this->_data);
        }

        ob_clean();
        header('Location: ' . ($this->_url ?? '/'));
        exit;
    }

    public function __destruct() {
        $this->send();
    }
}
