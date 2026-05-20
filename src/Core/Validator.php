<?php

declare(strict_types=1);

namespace App\Core;

final class Validator
{
    public static function make(array $data, array $rules): array
    {
        $errors = [];
        $validated = [];

        foreach ($rules as $field => $fieldRules) {
            $value = $data[$field] ?? null;

            foreach ($fieldRules as $rule) {
                if ($rule === 'required' && ($value === null || $value === '')) {
                    $errors[$field][] = 'This field is required.';
                }

                if ($rule === 'email' && $value && !filter_var((string) $value, FILTER_VALIDATE_EMAIL)) {
                    $errors[$field][] = 'Please enter a valid email address.';
                }

                if ($rule === 'url' && $value && !filter_var((string) $value, FILTER_VALIDATE_URL)) {
                    $errors[$field][] = 'Please enter a valid URL.';
                }

                if (str_starts_with($rule, 'min:') && mb_strlen((string) $value) < (int) substr($rule, 4)) {
                    $errors[$field][] = 'Please enter at least ' . (int) substr($rule, 4) . ' characters.';
                }

                if (str_starts_with($rule, 'max:') && mb_strlen((string) $value) > (int) substr($rule, 4)) {
                    $errors[$field][] = 'Please keep this field under ' . (int) substr($rule, 4) . ' characters.';
                }

                if (str_starts_with($rule, 'in:')) {
                    $allowed = explode(',', substr($rule, 3));

                    if ($value !== null && !in_array((string) $value, $allowed, true)) {
                        $errors[$field][] = 'Invalid selection.';
                    }
                }
            }

            $validated[$field] = is_string($value) ? trim($value) : $value;
        }

        return [$validated, $errors];
    }
}
