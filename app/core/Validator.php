<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Minimal rule-based validator.
 *   Validator::make($_POST, ['email' => 'required|email|max:150', 'company_id' => 'nullable|int|exists:companies'])
 * Returns [cleanData, errors].
 */
final class Validator
{
    public static function make(array $input, array $rules): array
    {
        $clean = [];
        $errors = [];

        foreach ($rules as $field => $ruleString) {
            $rulesList = explode('|', $ruleString);
            $value = $input[$field] ?? null;
            if (is_string($value)) {
                $value = trim($value);
            }
            $label = ucfirst(str_replace(['_id', '_'], ['', ' '], $field));
            $numeric = (bool) array_intersect(['numeric', 'int'], $rulesList);
            $empty = $value === null || $value === '' || $value === [];

            if ($empty) {
                if (in_array('required', $rulesList, true)) {
                    $errors[$field] = "$label is required.";
                } else {
                    $clean[$field] = in_array('bool', $rulesList, true) ? 0 : null;
                }
                continue;
            }

            foreach ($rulesList as $rule) {
                [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);
                $error = match ($name) {
                    'email'    => filter_var($value, FILTER_VALIDATE_EMAIL) ? null : "Enter a valid email address.",
                    'url'      => filter_var($value, FILTER_VALIDATE_URL) ? null : "Enter a valid URL, including https://.",
                    'int'      => filter_var($value, FILTER_VALIDATE_INT) !== false ? null : "$label must be a whole number.",
                    'numeric'  => is_numeric($value) ? null : "$label must be a number.",
                    'min'      => $numeric ? ((float) $value >= (float) $arg ? null : "$label must be at least $arg.") : (mb_strlen((string) $value) >= (int) $arg ? null : "$label must be at least $arg characters."),
                    'max'      => $numeric ? ((float) $value <= (float) $arg ? null : "$label may not exceed $arg.") : (mb_strlen((string) $value) <= (int) $arg ? null : "$label may not be longer than $arg characters."),
                    'date'     => self::isDate((string) $value, 'Y-m-d') ? null : "Enter a valid date.",
                    'datetime' => self::isDate((string) $value, 'Y-m-d\TH:i') || self::isDate((string) $value, 'Y-m-d H:i') || self::isDate((string) $value, 'Y-m-d H:i:s') ? null : "Enter a valid date and time.",
                    'in'       => in_array((string) $value, explode(',', (string) $arg), true) ? null : "Choose a valid option.",
                    'exists'   => Database::value("SELECT COUNT(*) FROM `$arg` WHERE id = ?", [(int) $value]) ? null : "The selected $label does not exist.",
                    'unique'   => self::unique($arg, $field, $value) ? null : "This $label is already in use.",
                    'phone'    => preg_match('/^[0-9 +()\-]{7,20}$/', (string) $value) ? null : "Enter a valid phone number.",
                    default    => null,
                };
                if ($error) {
                    $errors[$field] = $error;
                    break;
                }
            }

            if (!isset($errors[$field])) {
                if (in_array('datetime', $rulesList, true)) {
                    $value = date('Y-m-d H:i:s', strtotime(str_replace('T', ' ', (string) $value)));
                } elseif (in_array('int', $rulesList, true)) {
                    $value = (int) $value;
                } elseif (in_array('bool', $rulesList, true)) {
                    $value = $value ? 1 : 0;
                } elseif (in_array('email', $rulesList, true)) {
                    $value = strtolower((string) $value);
                }
                $clean[$field] = $value;
            }
        }

        return [$clean, $errors];
    }

    private static function isDate(string $value, string $format): bool
    {
        $d = \DateTime::createFromFormat($format, $value);
        return $d && $d->format($format) === $value;
    }

    /** unique:table,ignoreId */
    private static function unique(?string $arg, string $field, mixed $value): bool
    {
        [$table, $ignore] = array_pad(explode(',', (string) $arg), 2, 0);
        return !Database::value("SELECT COUNT(*) FROM `$table` WHERE `$field` = ? AND id <> ?", [$value, (int) $ignore]);
    }
}
