<?php
namespace ALF\Guards;

class CsrfGuard extends Guard {

    public function handle($continue) {
        $method = \ALF\Request::get('method');

        if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            if (session_status() !== PHP_SESSION_ACTIVE) {
                session_start();
            }
            $token = $_POST['_csrf'] ?? null;
            $sessionToken = $_SESSION['_csrf'] ?? '';

            if ($token === null || !hash_equals($sessionToken, $token)) {
                http_response_code(419);
                echo '419 - Page Expired';
                exit;
            }

            // roteer token na elke geslaagde request
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }

        return $continue();
    }
}
