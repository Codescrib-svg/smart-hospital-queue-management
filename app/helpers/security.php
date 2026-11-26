
<?php

/*
|--------------------------------------------------------------------------
| Security and Utility Helpers
|--------------------------------------------------------------------------
*/

// Safely display data in HTML.
function e($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

// Generate a CSRF token.
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(
            random_bytes(32)
        );
    }

    return $_SESSION['csrf_token'];
}

// Verify a submitted CSRF token.
function verify_csrf_token($token): bool
{
    return isset($_SESSION['csrf_token'])
        && is_string($token)
        && hash_equals($_SESSION['csrf_token'], $token);
}

// Store a temporary notification.
function set_flash(string $key, string $message): void
{
    $_SESSION['flash'][$key] = $message;
}

// Retrieve and remove a temporary notification.
function get_flash(string $key): ?string
{
    if (!isset($_SESSION['flash'][$key])) {
        return null;
    }

    $message = $_SESSION['flash'][$key];

    unset($_SESSION['flash'][$key]);

    return $message;
}

// Retrieve the currently authenticated user.
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

// Restrict access to authenticated users with permitted roles.
function require_role(array $allowedRoles): void
{
    $user = current_user();

    if (!$user) {
        header('Location: index.php?page=login');
        exit;
    }

    if (!in_array($user['role'], $allowedRoles, true)) {
        http_response_code(403);
        exit('403 - Access denied.');
    }
}
