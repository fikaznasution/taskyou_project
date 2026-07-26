<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config.php';

function isLoggedIn(): bool
{
    return !empty($_SESSION['user_id']);
}

function requireLoginPage(): void
{
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function requireLoginApi(): void
{
    if (!isLoggedIn()) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'message' => 'Sesi berakhir, silakan login kembali.',
        ]);
        exit;
    }
}

function currentUserId(): int
{
    return (int) ($_SESSION['user_id'] ?? 0);
}

function currentUserName(): string
{
    return $_SESSION['user_name'] ?? '';
}

function currentUserEmail(): string
{
    return $_SESSION['user_email'] ?? '';
}

function userInitials(string $name): string
{
    $words = preg_split('/\s+/', trim($name));
    $initials = '';
    foreach (array_slice($words, 0, 2) as $w) {
        if ($w !== '') $initials .= mb_strtoupper(mb_substr($w, 0, 1));
    }
    return $initials !== '' ? $initials : '?';
}

function passwordRules(string $password): array
{
    return [
        'length' => strlen($password) >= 8,
        'upper'  => (bool) preg_match('/[A-Z]/', $password),
        'number' => (bool) preg_match('/[0-9]/', $password),
        'symbol' => (bool) preg_match('/[^A-Za-z0-9]/', $password),
    ];
}

function isStrongPassword(string $password): bool
{
    return !in_array(false, passwordRules($password), true);
}

function normalizeEmail(string $email): string
{
    return strtolower(trim($email));
}
