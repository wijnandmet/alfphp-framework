<?php
namespace ALF\Guards;

class AuthGuard extends Guard {

    public function handle($continue) {
        if (!auth()->check()) {
            redirect('/login')->send();
        }
        return $continue();
    }
}
