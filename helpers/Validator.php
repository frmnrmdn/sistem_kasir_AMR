<?php
// ============================================
// helpers/Validator.php
// Validasi input backend
// ============================================

class Validator {

    private array $errors = [];
    private array $data   = [];

    public function __construct(array $input) {
        // Sanitasi dasar semua input
        foreach ($input as $key => $value) {
            $this->data[$key] = is_string($value) ? trim(htmlspecialchars($value, ENT_QUOTES, 'UTF-8')) : $value;
        }
    }

    public function required(string $field, string $label): self {
        if (empty($this->data[$field]) && $this->data[$field] !== '0') {
            $this->errors[$field] = "$label wajib diisi.";
        }
        return $this;
    }

    public function minLength(string $field, int $min, string $label): self {
        if (isset($this->data[$field]) && strlen($this->data[$field]) < $min) {
            $this->errors[$field] = "$label minimal $min karakter.";
        }
        return $this;
    }

    public function maxLength(string $field, int $max, string $label): self {
        if (isset($this->data[$field]) && strlen($this->data[$field]) > $max) {
            $this->errors[$field] = "$label maksimal $max karakter.";
        }
        return $this;
    }

    public function integer(string $field, string $label): self {
        if (isset($this->data[$field]) && !filter_var($this->data[$field], FILTER_VALIDATE_INT)) {
            $this->errors[$field] = "$label harus berupa angka.";
        }
        return $this;
    }

    public function min(string $field, int $min, string $label): self {
        if (isset($this->data[$field]) && (int)$this->data[$field] < $min) {
            $this->errors[$field] = "$label minimal $min.";
        }
        return $this;
    }

    public function inArray(string $field, array $allowed, string $label): self {
        if (isset($this->data[$field]) && !in_array($this->data[$field], $allowed)) {
            $this->errors[$field] = "$label tidak valid. Pilihan: " . implode(', ', $allowed);
        }
        return $this;
    }

    public function passes(): bool {
        return empty($this->errors);
    }

    public function getErrors(): array {
        return $this->errors;
    }

    public function getClean(): array {
        return $this->data;
    }
}