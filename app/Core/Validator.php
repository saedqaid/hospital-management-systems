<?php
/**
 * System design and analysis: Saeed Abdulqader Al-Sabry (سعيد عبدالقادر الصبري).
 */
namespace App\Core;

/**
 * Input validation helper.
 */
class Validator
{
    private array $errors = [];
    private array $data;

    public function __construct(array $data = [])
    {
        $this->data = $data;
    }

    public static function make(array $data = []): self
    {
        return new self($data);
    }

    public function validate(array $data, array $rules): self
    {
        $this->data = $data;
        foreach ($rules as $field => $ruleStr) {
            $ruleList = is_array($ruleStr) ? $ruleStr : explode('|', $ruleStr);
            foreach ($ruleList as $r) {
                if ($r === 'required') {
                    $this->required($field);
                } elseif ($r === 'numeric') {
                    $this->numeric($field);
                } elseif ($r === 'email') {
                    $this->email($field);
                } elseif ($r === 'date') {
                    $this->date($field);
                }
            }
        }
        return $this;
    }

    public function getErrors(): array
    {
        return $this->errors();
    }

    public function required(string $field, string $label = ''): self
    {
        $label = $label ?: $field;
        if (!isset($this->data[$field]) || trim((string)$this->data[$field]) === '') {
            $this->errors[$field] = "{$label} is required";
        }
        return $this;
    }

    public function email(string $field, string $label = ''): self
    {
        $label = $label ?: $field;
        if (!empty($this->data[$field]) && !filter_var($this->data[$field], FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field] = "{$label} must be a valid email";
        }
        return $this;
    }

    public function minLength(string $field, int $min, string $label = ''): self
    {
        $label = $label ?: $field;
        if (!empty($this->data[$field]) && mb_strlen($this->data[$field]) < $min) {
            $this->errors[$field] = "{$label} must be at least {$min} characters";
        }
        return $this;
    }

    public function maxLength(string $field, int $max, string $label = ''): self
    {
        $label = $label ?: $field;
        if (!empty($this->data[$field]) && mb_strlen($this->data[$field]) > $max) {
            $this->errors[$field] = "{$label} must not exceed {$max} characters";
        }
        return $this;
    }

    public function numeric(string $field, string $label = ''): self
    {
        $label = $label ?: $field;
        if (!empty($this->data[$field]) && !is_numeric($this->data[$field])) {
            $this->errors[$field] = "{$label} must be a number";
        }
        return $this;
    }

    public function date(string $field, string $label = ''): self
    {
        $label = $label ?: $field;
        if (!empty($this->data[$field]) && !strtotime($this->data[$field])) {
            $this->errors[$field] = "{$label} must be a valid date";
        }
        return $this;
    }

    public function in(string $field, array $values, string $label = ''): self
    {
        $label = $label ?: $field;
        if (!empty($this->data[$field]) && !in_array($this->data[$field], $values)) {
            $this->errors[$field] = "{$label} must be one of: " . implode(', ', $values);
        }
        return $this;
    }

    public function unique(string $field, string $table, string $column, ?int $exceptId = null, string $label = ''): self
    {
        $label = $label ?: $field;
        if (!empty($this->data[$field])) {
            $db = Database::getInstance();
            $sql = "SELECT COUNT(*) as cnt FROM `{$table}` WHERE `{$column}` = ?";
            $params = [$this->data[$field]];
            if ($exceptId) {
                $sql .= " AND id != ?";
                $params[] = $exceptId;
            }
            $row = $db->fetchOne($sql, $params);
            if ($row && $row['cnt'] > 0) {
                $this->errors[$field] = "{$label} already exists";
            }
        }
        return $this;
    }

    public function confirmed(string $field, string $confirmField, string $label = ''): self
    {
        $label = $label ?: $field;
        if (($this->data[$field] ?? '') !== ($this->data[$confirmField] ?? '')) {
            $this->errors[$field] = "{$label} confirmation does not match";
        }
        return $this;
    }

    public function passes(): bool
    {
        return empty($this->errors);
    }

    public function fails(): bool
    {
        return !$this->passes();
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function firstError(): ?string
    {
        return $this->errors ? reset($this->errors) : null;
    }
}
