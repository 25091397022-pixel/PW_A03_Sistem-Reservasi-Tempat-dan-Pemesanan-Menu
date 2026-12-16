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
public static function generateVoidOtp(): string
    {
        // Slot waktu per 5 menit (300 detik)
        $timeSlice = floor(time() / 300);
        $secretKey = 'TEMAN_SETIA_VOID_OTP_SECRET_2026';
        $hash = hash_hmac('sha256', (string)$timeSlice, $secretKey);
        // Ambil 6 digit angka
        $code = hexdec(substr($hash, 0, 8)) % 1000000;
        return str_pad((string)$code, 6, '0', STR_PAD_LEFT);
    }

    public static function verifyVoidOtp(string $inputOtp): bool
    {
        $inputOtp = trim($inputOtp);
        if ($inputOtp === '') {
            return false;
        }
        $secretKey = 'TEMAN_SETIA_VOID_OTP_SECRET_2026';
        $currentSlice = floor(time() / 300);

        // Cek slot waktu sekarang dan 1 slot sebelumnya (toleransi perpindahan menit)
        for ($i = 0; $i <= 1; $i++) {
            $hash = hash_hmac('sha256', (string)($currentSlice - $i), $secretKey);
            $validCode = str_pad((string)(hexdec(substr($hash, 0, 8)) % 1000000), 6, '0', STR_PAD_LEFT);
            if (hash_equals($validCode, $inputOtp)) {
                return true;
            }
        }
        return false;
    }
    }
