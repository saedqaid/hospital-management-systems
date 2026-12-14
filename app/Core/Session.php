<?php
/**
 * System design and analysis: Saeed Abdulqader Al-Sabry (سعيد عبدالقادر الصبري).
 */
namespace App\Core;

/**
 * Secure session management with flash messages and timeout.
 */
class Session
{
    private static bool $started = false;

    public static function start(): void
    {
        if (self::$started || session_status() === PHP_SESSION_ACTIVE) {
            self::$started = true;
            return;
        }
        ini_set('session.use_strict_mode', '1');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_samesite', 'Lax');
        session_name('HMS_SESSION');
        session_start();
        self::$started = true;

        // Session timeout (30 minutes)
        $timeout = 1800;
        if (isset($_SESSION['_last_activity']) && (time() - $_SESSION['_last_activity']) > $timeout) {
            self::destroy();
            self::start();
        }
        $_SESSION['_last_activity'] = time();
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function has(string $key): bool
    {
        return isset($_SESSION[$key]);
    }

    public static function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public static function setFlash(string $type, mixed $message): void
    {
        $_SESSION['_flash'][$type] = $message;
    }

    public static function getFlash(string $type, mixed $default = null): mixed
    {
        $msg = $_SESSION['_flash'][$type] ?? $default;
        unset($_SESSION['_flash'][$type]);
        return $msg;
    }

    public static function getAllFlash(): array
    {
        $flash = $_SESSION['_flash'] ?? [];
        $alerts = [];
        foreach ($flash as $key => $val) {
            // Keep structured form payload keys (e.g. errors, old) for the target view templates
            if (!in_array($key, ['errors', 'old', '_old_input', '_old_prescription'], true)) {
                $alerts[$key] = $val;
                unset($_SESSION['_flash'][$key]);
            }
        }
        return $alerts;
    }

    public static function destroy(): void
    {
        session_unset();
        session_destroy();
        self::$started = false;
    }

    public static function regenerate(): void
    {
        session_regenerate_id(true);
    }
}
