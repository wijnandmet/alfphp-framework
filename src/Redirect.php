<?php
namespace ALF;

class Redirect {

    public function __construct($url, $data = []) {
        if (!empty($data)) {
            if (session_status() !== PHP_SESSION_ACTIVE) {
                session_start();
            }
            $_SESSION['__flash'] = array_merge($_SESSION['__flash'] ?? [], $data);
        }

        ob_clean();
        header('Location: ' . $url);
        exit;
    }
}
