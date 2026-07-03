<?php

declare(strict_types=1);

namespace App\Rules;

use App\Domain\Funnel\Support\PageSchemaValidator;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidPageSchema implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_array($value)) {
            $fail('The :attribute must be a page schema object.');

            return;
        }

        $errors = app(PageSchemaValidator::class)->validate($value);

        foreach ($errors as $error) {
            $fail($error);
        }
    }
}
