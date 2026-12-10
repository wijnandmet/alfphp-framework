<?php
namespace ALF\Validations;

class ResetPasswordValidation extends \ALF\Validation {
    protected function rules() {
        return [
            'token' => 'required|string',
            'email' => 'required|email',
            'password' => 'required|string|min:8|confirmed',
        ];
    }
}
