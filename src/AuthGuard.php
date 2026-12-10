<?php
namespace ALF;

class AuthGuard extends Guard {

    public function handle($continue) {
        if (!auth()->check()) {
            redirect('/login');
        }
        return $continue();
    }
}
