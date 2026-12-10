<?php
namespace ALF;

use ALF\Database\Query;
use ALF\Routes\Route;
use App\Models\UserModel;

class Auth {

    public static function loadRoutes(): void {
        Route::get('/login', \ALF\Controllers\AuthController::class, 'showLogin');
        Route::post('/login', \ALF\Controllers\AuthController::class, 'login');
        Route::get('/register', \ALF\Controllers\AuthController::class, 'showRegister');
        Route::post('/register', \ALF\Controllers\AuthController::class, 'register');
        Route::get('/logout', \ALF\Controllers\AuthController::class, 'logout');
        Route::get('/forgot-password', \ALF\Controllers\AuthController::class, 'showForgot');
        Route::post('/forgot-password', \ALF\Controllers\AuthController::class, 'forgot');
        Route::get('/reset-password', \ALF\Controllers\AuthController::class, 'showReset');
        Route::post('/reset-password', \ALF\Controllers\AuthController::class, 'reset');
    }

    private ?UserModel $_user = null;
    private bool $_userLoaded = false;

    public function check(): bool {
        $this->loadUser();
        return $this->_user !== null;
    }

    public function user(): ?UserModel {
        $this->loadUser();
        return $this->_user;
    }

    public function __get(string $name) {
        if ($name === 'user') {
            return $this->user();
        }
        return null;
    }

    public function attempt(string $email, string $password): bool {
        $this->ensureSession();

        $user = UserModel::model()->where('email', $email)->first();

        if ($user === null || !password_verify($password, $user->password)) {
            return false;
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user->id;
        $this->resetUser($user);

        return true;
    }

    public function register(string $name, string $email, string $password): UserModel {
        $user = new UserModel;
        $user->name = $name;
        $user->email = $email;
        $user->password = password_hash($password, PASSWORD_DEFAULT);
        $user->save();
        return $user;
    }

    public function logout(): void {
        $this->ensureSession();
        unset($_SESSION['user_id']);
        $this->resetUser(null);
    }

    public function forgot(string $email): void {
        $user = UserModel::model()->where('email', $email)->first();
        if ($user === null) {
            return;
        }

        $token = bin2hex(random_bytes(32));
        $hashed = hash('sha256', $token);
        $expires = date('Y-m-d H:i:s', time() + 3600);

        $query = new Query;
        $query->execute('DELETE FROM `password_resets` WHERE `email` = :email', ['email' => $email]);
        $query->execute('DELETE FROM `password_resets` WHERE `expires_at` < :now', ['now' => date('Y-m-d H:i:s')]);
        $query->execute(
            'INSERT INTO `password_resets` (`email`, `token`, `expires_at`) VALUES (:email, :token, :expires_at)',
            ['email' => $email, 'token' => $hashed, 'expires_at' => $expires]
        );

        $baseUrl = rtrim(env('APP_URL') ?: ('http://' . (Request::get('host') ?: 'localhost')), '/');
        $resetUrl = "{$baseUrl}/reset-password?token={$token}&email=" . urlencode($email);

        $body = view('mail/reset')
            ->with(['name' => $user->name, 'resetUrl' => $resetUrl])
            ->render();

        Mail::send($email, 'Wachtwoord resetten', $body);
    }

    public function reset(string $email, string $token, string $password): bool {
        $query = new Query;
        $rows = $query->table('password_resets')->where('email', $email)->order('id DESC')->limit(1)->get();
        $reset = $rows[0] ?? null;

        if ($reset === null) {
            return false;
        }

        $hashed = hash('sha256', $token);
        $valid = hash_equals($reset['token'], $hashed)
            && strtotime($reset['expires_at']) > time();

        if (!$valid) {
            return false;
        }

        $user = UserModel::model()->where('email', $email)->first();
        if ($user === null) {
            return false;
        }

        $user->password = password_hash($password, PASSWORD_DEFAULT);
        $user->save();

        $query->execute('DELETE FROM `password_resets` WHERE `email` = :email', ['email' => $email]);
        $query->execute('DELETE FROM `password_resets` WHERE `expires_at` < :now', ['now' => date('Y-m-d H:i:s')]);

        return true;
    }

    private function loadUser(): void {
        if ($this->_userLoaded) {
            return;
        }
        $this->_userLoaded = true;
        $this->ensureSession();

        $id = $_SESSION['user_id'] ?? null;
        if ($id === null) {
            return;
        }

        $user = UserModel::model()->where('id', (int) $id)->first();
        if ($user !== null) {
            unset($user->_data['password']);
            $this->_user = $user;
        }
    }

    private function resetUser(?UserModel $user): void {
        $this->_user = $user;
        $this->_userLoaded = true;
        if ($user !== null) {
            unset($user->_data['password']);
        }
    }

    private function ensureSession(): void {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
    }
}
