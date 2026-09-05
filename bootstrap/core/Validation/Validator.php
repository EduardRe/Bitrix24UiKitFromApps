<?php

declare(strict_types=1);

namespace Bootstrap\Core\Validation;

final class Validator
{
    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, string>  $rules
     * @return array<string, mixed>
     */
    public static function validate(array $data, array $rules): array
    {
        $errors = [];

        foreach ($rules as $field => $fieldRules) {
            $value = $data[$field] ?? null;
            $rulesList = array_filter(array_map('trim', explode('|', $fieldRules)));

            foreach ($rulesList as $rule) {
                [$name, $argument] = self::parseRule($rule);

                if ($name === 'required' && ($value === null || $value === '')) {
                    $errors[$field][] = "The {$field} field is required.";

                    continue;
                }

                if (($value === null || $value === '') && $name !== 'required') {
                    continue;
                }

                if ($name === 'integer' && filter_var($value, FILTER_VALIDATE_INT) === false) {
                    $errors[$field][] = "The {$field} must be an integer.";

                    continue;
                }

                if ($name === 'min' && is_numeric($value) && (float) $value < (float) $argument) {
                    $errors[$field][] = "The {$field} must be at least {$argument}.";

                    continue;
                }

                if ($name === 'max' && is_numeric($value) && (float) $value > (float) $argument) {
                    $errors[$field][] = "The {$field} may not be greater than {$argument}.";

                    continue;
                }

                if ($name === 'in') {
                    $allowed = array_map('trim', explode(',', (string) $argument));
                    if (! in_array((string) $value, $allowed, true)) {
                        $errors[$field][] = "The {$field} must be one of: ".implode(', ', $allowed).'.';
                    }
                }
            }
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        return $data;
    }

    /**
     * @return array{0:string,1:string}
     */
    private static function parseRule(string $rule): array
    {
        $parts = explode(':', $rule, 2);

        return [trim($parts[0]), $parts[1] ?? ''];
    }
}
