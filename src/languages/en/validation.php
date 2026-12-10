<?php
return [
    'validation' => [
        'required' => 'The :field field is required.',
        'nullable' => 'The :field field may be null.',
        'string' => 'The :field field must be a string.',
        'integer' => 'The :field field must be an integer.',
        'numeric' => 'The :field field must be a number.',
        'boolean' => 'The :field field must be true or false.',
        'array' => 'The :field field must be an array.',
        'date' => 'The :field field must be a valid date.',
        'email' => 'The :field field must be a valid email address.',
        'url' => 'The :field field must be a valid URL.',
        'alpha' => 'The :field field must only contain letters.',
        'alpha_num' => 'The :field field must only contain letters and numbers.',
        'alpha_dash' => 'The :field field must only contain letters, numbers, dashes and underscores.',
        'min' => 'The :field field must be at least :param1.',
        'max' => 'The :field field may not be greater than :param1.',
        'between' => 'The :field field must be between :param1 and :param2.',
        'in' => 'The :field field must be one of: :param1.',
        'not_in' => 'The :field field may not be one of: :param1.',
        'confirmed' => 'The :field field confirmation does not match.',
        'same' => 'The :field field must match :param1.',
        'different' => 'The :field field must differ from :param1.',
        'unique' => 'The :field field has already been taken.',
        'file' => 'The :field field must be a valid uploaded file.',
        'mimes' => 'The :field field must be a file of type: :param1.',
    ]
];
