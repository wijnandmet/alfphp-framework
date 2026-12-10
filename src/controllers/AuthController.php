<?php

namespace ALF\Controllers;

use ALF\Validations\ForgotPasswordValidation;
use ALF\Validations\LoginValidation;
use ALF\Validations\RegisterValidation;
use ALF\Validations\ResetPasswordValidation;

class AuthController
{
    public function showLogin(): string
    {
        return view('auth/login')->render();
    }

    public function login(LoginValidation $validation): void
    {
        $data = $validation->execute();

        if (auth()->attempt($data['email'], $data['password'])) {
            redirect('/')->with(['success' => 'Welkom!'])->send();
        }

        redirect('/login')->with(['errors' => ['email' => ['Onjuiste e-mail of wachtwoord.']]])->send();
    }

    public function showRegister(): string
    {
        return view('auth/register')->render();
    }

    public function register(RegisterValidation $validation): void
    {
        $data = $validation->execute();

        auth()->register($data['name'], $data['email'], $data['password']);
        auth()->attempt($data['email'], $data['password']);

        redirect('/')->with(['success' => 'Account aangemaakt!'])->send();
    }

    public function logout(): void
    {
        auth()->logout();
        redirect('/login')->with(['success' => 'Uitgelogd.'])->send();
    }

    public function showForgot(): string
    {
        return view('auth/forgot')->render();
    }

    public function forgot(ForgotPasswordValidation $validation): void
    {
        $data = $validation->execute();
        auth()->forgot($data['email']);

        redirect('/login')->with(['success' => 'Als dit e-mailadres bestaat, is er een reset-link verzonden.'])->send();
    }

    public function showReset(): string
    {
        $params = \ALF\Request::get('params') ?? [];
        return view('auth/reset')
            ->with(['token' => $params['token'] ?? '', 'email' => $params['email'] ?? ''])
            ->render();
    }

    public function reset(ResetPasswordValidation $validation): void
    {
        $data = $validation->execute();

        if (auth()->reset($data['email'], $data['token'], $data['password'])) {
            redirect('/login')->with(['success' => 'Wachtwoord gewijzigd. Je kunt nu inloggen.'])->send();
        }

        redirect('/reset-password')->with(['errors' => ['token' => ['Deze reset-link is ongeldig of verlopen.']]])->send();
    }
}
