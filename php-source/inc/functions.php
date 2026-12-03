<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/lang.php';
date_default_timezone_set('Asia/Almaty');

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec("SET time_zone = '+05:00'");
    }
    return $pdo;
}
function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function money($n): string { return number_format((int)$n, 0, '.', "\u{00A0}") . "\u{00A0}₸"; }
function redirect(string $url): void { header('Location: ' . $url); exit; }
function flash(?string $msg = null, string $type = 'ok') {
    if ($msg !== null) { $_SESSION['flash'] = [$msg, $type]; return null; }
    $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f;
}
function customer(): ?array { return $_SESSION['customer'] ?? null; }
function staff(): ?array { return $_SESSION['staff'] ?? null; }
function cart(): array { return $_SESSION['cart'] ?? []; }
function cart_count(): int { return array_sum(cart()); }

// Validation helpers (same rules as in the Data Dictionary)
function valid_phone(string $p): bool { return (bool)preg_match('/^\+7\d{10}$/', $p); }
function clean_phone(string $p): string { return preg_replace('/[^\d+]/', '', $p); }
function valid_email(string $m): bool { return strlen($m) <= 50 && filter_var($m, FILTER_VALIDATE_EMAIL) !== false; }
function valid_name(string $n): bool { return (bool)preg_match('/^[\p{L} \-]{2,50}$/u', $n); }
function valid_password(string $p): bool { return strlen($p) >= 8 && strlen($p) <= 20 && preg_match('/\d/', $p); }
function len(string $s): int { return mb_strlen($s, 'UTF-8'); }

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function check_csrf(): void {
    if (($_POST['csrf'] ?? '') !== ($_SESSION['csrf'] ?? null)) { http_response_code(400); exit('Invalid form token'); }
}
function occasions(): array { return db()->query('SELECT * FROM Occasions ORDER BY OccasionID')->fetchAll(); }
