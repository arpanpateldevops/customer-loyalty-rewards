<?php
declare(strict_types=1);

function utf8_length(string $value): int {
    if (function_exists('mb_strlen')) return mb_strlen($value, 'UTF-8');
    $count = preg_match_all('/./us', $value);
    return $count === false ? strlen($value) : $count;
}
function valid_name(string $value): bool {
    $value = trim($value);
    return utf8_length($value) >= 2 && utf8_length($value) <= 80
        && preg_match("/^[\\p{L}\\p{M}][\\p{L}\\p{M}\\s.'-]*$/u", $value) === 1;
}
function valid_email_address(string $value): bool {
    return strlen($value) <= 190 && filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
}
function valid_password_strength(string $value): bool {
    return strlen($value) >= 10 && preg_match('/[a-z]/', $value)
        && preg_match('/[A-Z]/', $value) && preg_match('/[0-9]/', $value);
}
function valid_phone_number(string $value): bool {
    $value = trim($value);
    return $value === '' || preg_match('/^\\+?[0-9][0-9\\s-]{7,15}$/', $value) === 1;
}
function valid_product_code(string $value): bool {
    return preg_match('/^[A-Z0-9-]{8,40}$/', strtoupper(trim($value))) === 1;
}
function valid_positive_integer(mixed $value, int $max = 1000000): bool {
    $filtered = filter_var($value, FILTER_VALIDATE_INT);
    return $filtered !== false && $filtered > 0 && $filtered <= $max;
}
