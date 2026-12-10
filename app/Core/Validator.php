<?php

declare(strict_types=1);

namespace App\Core;

final class Validator
{
    /**
     * Validate input against a simple rule string such as "required|email|max:190".
     * Returns an empty array when validation passes.
     */
    public static function validate(array $data, array $rules): array
    {
        $errors = [];

        foreach ($rules as $field => $ruleString) {
            $value = $data[$field] ?? null;
            $fieldRules = explode('|', $ruleString);
            $required = in_array('required', $fieldRules, true);
            $numericField = in_array('numeric', $fieldRules, true)
                || in_array('integer', $fieldRules, true)
                || is_int($value)
                || is_float($value);

            if (!$required && self::isEmpty($value)) {
                continue;
            }

            foreach ($fieldRules as $rule) {
                [$name, $parameter] = array_pad(explode(':', $rule, 2), 2, null);
                $label = self::label($field);
                $message = null;

                switch ($name) {
                    case 'required':
                        if (self::isEmpty($value)) {
                            $message = $label . ' is required.';
                        }
                        break;

                    case 'string':
                        if (!is_string($value)) {
                            $message = $label . ' must be text.';
                        }
                        break;

                    case 'email':
                        if (!is_string($value) || filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
                            $message = $label . ' must be a valid email address.';
                        }
                        break;

                    case 'min':
                        if ($numericField) {
                            if (is_numeric($value) && (float) $value < (float) $parameter) {
                                $message = sprintf('%s must be at least %s.', $label, $parameter);
                            }
                        } elseif (is_string($value) && mb_strlen(trim($value)) < (int) $parameter) {
                            $message = sprintf('%s must be at least %d characters.', $label, (int) $parameter);
                        }
                        break;

                    case 'max':
                        if ($numericField) {
                            if (is_numeric($value) && (float) $value > (float) $parameter) {
                                $message = sprintf('%s may not be greater than %s.', $label, $parameter);
                            }
                        } elseif (is_string($value) && mb_strlen(trim($value)) > (int) $parameter) {
                            $message = sprintf('%s may not be longer than %d characters.', $label, (int) $parameter);
                        }
                        break;

                    case 'in':
                        $allowed = explode(',', (string) $parameter);
                        if (!in_array((string) $value, $allowed, true)) {
                            $message = $label . ' is not a valid option.';
                        }
                        break;

                    case 'integer':
                        if (filter_var($value, FILTER_VALIDATE_INT) === false) {
                            $message = $label . ' must be a whole number.';
                        }
                        break;

                    case 'numeric':
                        if (!is_numeric($value)) {
                            $message = $label . ' must be a number.';
                        }
                        break;

                    case 'date':
                        $date = is_string($value) ? \DateTimeImmutable::createFromFormat('!Y-m-d', $value) : false;
                        if ($date === false || $date->format('Y-m-d') !== $value) {
                            $message = $label . ' must be a valid date (YYYY-MM-DD).';
                        }
                        break;

                    case 'time':
                        if (!is_string($value) || preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $value) !== 1) {
                            $message = $label . ' must be a valid time (HH:MM).';
                        }
                        break;

                    case 'same':
                        if (($data[$parameter] ?? null) !== $value) {
                            $message = $label . ' does not match.';
                        }
                        break;

                    case 'boolean':
                        if (!in_array($value, [true, false, 1, 0, '1', '0'], true)) {
                            $message = $label . ' must be true or false.';
                        }
                        break;
                }

                if ($message !== null) {
                    $errors[$field][] = $message;
                }
            }
        }

        return $errors;
    }

    private static function isEmpty(mixed $value): bool
    {
        return $value === null || (is_string($value) && trim($value) === '');
    }

    private static function label(string $field): string
    {
        return ucfirst(str_replace('_', ' ', $field));
    }
}
