<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Small rule-based validator.
 * Rules: required, email, min:N, max:N, confirmed, in:a,b,c, int, between:A,B, url, unique:table,column
 */
final class Validator
{
    private array $errors = [];

    public function __construct(private array $data)
    {
    }

    public static function make(array $data, array $rules, array $labels = []): self
    {
        $v = new self($data);
        foreach ($rules as $field => $ruleString) {
            $v->check($field, explode('|', $ruleString), $labels[$field] ?? ucfirst(str_replace('_', ' ', $field)));
        }
        return $v;
    }

    private function check(string $field, array $rules, string $label): void
    {
        $value = $this->data[$field] ?? null;
        $value = is_string($value) ? trim($value) : $value;
        $empty = $value === null || $value === '';

        foreach ($rules as $rule) {
            [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);
            if ($name !== 'required' && $empty) {
                continue;
            }
            $error = match ($name) {
                'required'  => $empty ? "$label is required." : null,
                'email'     => filter_var($value, FILTER_VALIDATE_EMAIL) ? null : "$label must be a valid email address.",
                'min'       => mb_strlen((string) $value) >= (int) $arg ? null : "$label must be at least $arg characters.",
                'max'       => mb_strlen((string) $value) <= (int) $arg ? null : "$label must be at most $arg characters.",
                'confirmed' => ($value === ($this->data[$field . '_confirmation'] ?? null)) ? null : "$label confirmation does not match.",
                'in'        => in_array((string) $value, explode(',', (string) $arg), true) ? null : "$label is not a valid choice.",
                'int'       => filter_var($value, FILTER_VALIDATE_INT) !== false ? null : "$label must be a whole number.",
                'between'   => $this->between($value, (string) $arg) ? null : "$label must be between " . str_replace(',', ' and ', (string) $arg) . '.',
                'url'       => filter_var($value, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', (string) $value) ? null : "$label must be a valid link starting with http:// or https://.",
                'unique'    => $this->unique($value, (string) $arg) ? null : "This $label is already registered.",
                default     => throw new \InvalidArgumentException("Unknown rule $name"),
            };
            if ($error !== null) {
                $this->errors[$field] = $error;
                return;
            }
        }
    }

    private function between(mixed $value, string $arg): bool
    {
        [$a, $b] = array_map('intval', explode(',', $arg));
        $n = filter_var($value, FILTER_VALIDATE_INT);
        return $n !== false && $n >= $a && $n <= $b;
    }

    private function unique(mixed $value, string $arg): bool
    {
        [$table, $column] = explode(',', $arg);
        if (!preg_match('/^\w+$/', $table) || !preg_match('/^\w+$/', $column)) {
            throw new \InvalidArgumentException('Bad unique rule');
        }
        return DB::value("SELECT COUNT(*) FROM `$table` WHERE `$column` = ?", [$value]) == 0;
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function addError(string $field, string $message): void
    {
        $this->errors[$field] = $message;
    }
}
