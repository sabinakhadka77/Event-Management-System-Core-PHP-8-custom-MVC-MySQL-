<?php
class Validator
{
    public array $errors = [];

    public function required(array $d, string $k, string $label, int $max = 0): string
    {
        $v = trim((string)($d[$k] ?? ''));
        if ($v === '') $this->errors[$k] = "$label is required.";
        elseif ($max && mb_strlen($v) > $max) $this->errors[$k] = "$label must be at most $max characters.";
        return $v;
    }

    public function email(array $d, string $k = 'email'): string
    {
        $v = strtolower(trim((string)($d[$k] ?? '')));
        if (!filter_var($v, FILTER_VALIDATE_EMAIL) || strlen($v) > 150) $this->errors[$k] = 'Enter a valid email address.';
        return $v;
    }

    public function phone(array $d, string $k = 'phone'): string
    {
        $v = trim((string)($d[$k] ?? ''));
        if ($v !== '' && !preg_match('/^[0-9+\-\s()]{7,20}$/', $v)) $this->errors[$k] = 'Enter a valid phone number.';
        return $v;
    }

    public function datetime(array $d, string $k, string $label): ?int
    {
        $raw = trim((string)($d[$k] ?? ''));
        $dt = DateTime::createFromFormat('Y-m-d\TH:i', $raw) ?: DateTime::createFromFormat('Y-m-d H:i:s', $raw);
        if (!$dt) { $this->errors[$k] = "$label is not a valid date/time."; return null; }
        return $dt->getTimestamp();
    }

    public function fails(): bool { return !empty($this->errors); }
}
