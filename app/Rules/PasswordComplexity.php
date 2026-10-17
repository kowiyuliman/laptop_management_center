<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class PasswordComplexity implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * Rules:
     * 1. Minimum length: 8 characters
     * 2. Complexity: combination of at least 3 of 4 character types:
     *    a. Lowercase letters (a-z)
     *    b. Uppercase letters (A-Z)
     *    c. Numbers (0-9)
     *    d. Special characters (e.g. .,@#$%^&*()[]{})
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $password = (string) $value;

        if (strlen($password) < 8) {
            $fail('Kata sandi minimal harus 8 karakter.');
            return;
        }

        $categories = 0;
        if (preg_match('/[a-z]/', $password)) {
            $categories++;
        }
        if (preg_match('/[A-Z]/', $password)) {
            $categories++;
        }
        if (preg_match('/[0-9]/', $password)) {
            $categories++;
        }
        if (preg_match('/[^a-zA-Z0-9]/', $password)) {
            $categories++;
        }

        if ($categories < 3) {
            $fail('Kata sandi harus menggunakan kombinasi minimal 3 dari 4 jenis karakter: huruf kecil, huruf besar, angka, dan karakter khusus.');
        }
    }
}

