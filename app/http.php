<?php
declare(strict_types=1);

function escape(string|int|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function input(string $name): string
{
    $value = $_POST[$name] ?? '';
    return is_string($value) ? $value : '';
}

function redirect(string $location): never
{
    header('Location: ' . $location, true, 303);
    exit;
}

function abortRequest(int $status, string $message): never
{
    http_response_code($status);
    $page = 'error';
    $error = $message;
    require __DIR__ . '/view.php';
    exit;
}

function csrfToken(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrfField(): void
{
    echo '<input type="hidden" name="csrf" value="' . escape(csrfToken()) . '">';
}

function textLength(string $value, int $min, int $max): bool
{
    if (!mb_check_encoding($value, 'UTF-8')) {
        return false;
    }
    $length = mb_strlen($value, 'UTF-8');
    return $length >= $min && $length <= $max;
}

function options(array $choices, string $current): void
{
    foreach ($choices as $key => $label) {
        echo '<option value="' . escape($key) . '"' . ($key === $current ? ' selected' : '') . '>' . escape($label) . '</option>';
    }
}
