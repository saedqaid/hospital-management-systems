<?php
/**
 * System design and analysis: Saeed Abdulqader Al-Sabry (سعيد عبدالقادر الصبري).
 */
namespace App\Core;

/**
 * CSRF token generation and validation.
 */
class Csrf
{
    private static string $tokenKey = '_csrf_token';

    public static function generateToken(): string
    {
        $token = bin2hex(random_bytes(32));
        Session::set(self::$tokenKey, $token);
        return $token;
    }

    public static function generate(): string
    {
        return self::getToken();
    }

    public static function getToken(): string
    {
        $token = Session::get(self::$tokenKey);
        if (!$token) {
            $token = self::generateToken();
        }
        return $token;
    }

    public static function tokenField(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(self::getToken()) . '">';
    }

    public static function validate(?string $token = null): bool
    {
        $token = $token ?? ($_POST['csrf_token'] ?? '');
        $sessionToken = Session::get(self::$tokenKey);

        if (!$sessionToken || !$token) {
            return false;
        }

        $valid = hash_equals($sessionToken, $token);

        // Regenerate token after validation
        self::generateToken();

        return $valid;
    }

    public static function check(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && !self::validate()) {
            http_response_code(403);
            die('CSRF token validation failed. Please refresh the page and try again.');
        }
    }
}
