<?php
namespace ALF\Validations;

class RegisterValidation extends \ALF\Validation {
    protected function rules() {
        return [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
        ];
    }
}
