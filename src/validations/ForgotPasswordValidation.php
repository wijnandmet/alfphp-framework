<?php
namespace ALF\Validations;

class ForgotPasswordValidation extends \ALF\Validation {
    protected function rules() {
        return [
            'email' => 'required|email',
        ];
    }
}
