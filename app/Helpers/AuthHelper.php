<?php
namespace App\Helpers;

class AuthHelper
{
    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public static function getBaseUrl(): string
    {
        $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $pos = strpos($scriptName, '/public');
        if ($pos !== false) {
            return substr($scriptName, 0, $pos);
        }
        return '/sistem-reservasi-resto';
    }

    public static function isLoggedIn(): bool
    {
        self::startSession();
        return isset($_SESSION['user_id']);
    }

    public static function requireRole(array $allowedRoles): void
    {
        self::startSession();
        $base = self::getBaseUrl();
        if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], $allowedRoles, true)) {
            header("Location: $base/public/login.php?error=unauthorized");
            exit;
        }
    }

    public static function e(?string $text): string
    {
        return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
    }

    public static function redirectByRole(string $role): void
    {
        $base = self::getBaseUrl() . "/public";
        match ($role) {
            'admin'    => header("Location: $base/admin/dashboard.php"),
            'cashier'  => header("Location: $base/cashier/pos.php"),
            default    => header("Location: $base/customer/reservation.php"),
        };
        exit;
    }
}
