<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Server-side validation engine.
 */
final class Validator
{
    public static function validate(array $data, array $rules): array
    {
        $errors = [];

        foreach ($rules as $field => $ruleString) {
            $ruleList = is_array($ruleString) ? $ruleString : explode('|', $ruleString);
            $val = $data[$field] ?? null;
            $str = is_scalar($val) ? trim((string) $val) : '';
            $label = ucwords(str_replace('_', ' ', $field));

            foreach ($ruleList as $rule) {
                if ($rule === 'required' && ($val === null || $str === '')) {
                    $errors[$field] = "{$label} is required.";
                    break;
                }
                if ($str === '' && $rule !== 'required') {
                    continue;
                }
                if ($rule === 'email' && !filter_var($str, FILTER_VALIDATE_EMAIL)) {
                    $errors[$field] = "{$label} must be a valid email address.";
                    break;
                }
                if ($rule === 'numeric' && !is_numeric($str)) {
                    $errors[$field] = "{$label} must be a valid number.";
                    break;
                }
                if ($rule === 'date' && strtotime($str) === false) {
                    $errors[$field] = "{$label} must be a valid date.";
                    break;
                }
                if (str_starts_with($rule, 'min:')) {
                    $min = (float) substr($rule, 4);
                    if (in_array('numeric', $ruleList, true)) {
                        if ((float) $str < $min) {
                            $errors[$field] = "{$label} must be at least {$min}.";
                            break;
                        }
                    } elseif (mb_strlen($str) < (int) $min) {
                        $errors[$field] = "{$label} must be at least " . (int) $min . " characters.";
                        break;
                    }
                }
                if (str_starts_with($rule, 'max:')) {
                    $max = (float) substr($rule, 4);
                    if (in_array('numeric', $ruleList, true)) {
                        if ((float) $str > $max) {
                            $errors[$field] = "{$label} may not exceed {$max}.";
                            break;
                        }
                    } elseif (mb_strlen($str) > (int) $max) {
                        $errors[$field] = "{$label} may not exceed " . (int) $max . " characters.";
                        break;
                    }
                }
                if (str_starts_with($rule, 'in:')) {
                    $allowed = explode(',', substr($rule, 3));
                    if (!in_array($str, $allowed, true)) {
                        $errors[$field] = "Invalid value selected for {$label}.";
                        break;
                    }
                }
            }
        }

        return $errors;
    }
}
