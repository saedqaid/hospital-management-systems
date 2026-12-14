<?php
/**
 * System design and analysis: Saeed Abdulqader Al-Sabry (سعيد عبدالقادر الصبري).
 */
namespace App\Core;

/**
 * Simple file-based logger for the HMS application.
 */
class Logger
{
    private static string $logDir = '';

    private static function getLogDir(): string
    {
        if (empty(self::$logDir)) {
            self::$logDir = (defined('BASE_PATH') ? BASE_PATH : __DIR__ . '/../..') . '/storage/logs';
            if (!is_dir(self::$logDir)) {
                mkdir(self::$logDir, 0755, true);
            }
        }
        return self::$logDir;
    }

    public static function log(string $level, string $message, array $context = []): void
    {
        $date = date('Y-m-d H:i:s');
        $contextStr = $context ? ' ' . json_encode($context, JSON_UNESCAPED_UNICODE) : '';
        $line = "[{$date}] [{$level}] {$message}{$contextStr}" . PHP_EOL;

        $file = self::getLogDir() . '/app-' . date('Y-m-d') . '.log';
        file_put_contents($file, $line, FILE_APPEND | LOCK_EX);
    }

    public static function info(string $message, array $context = []): void
    {
        self::log('INFO', $message, $context);
    }

    public static function warning(string $message, array $context = []): void
    {
        self::log('WARNING', $message, $context);
    }

    public static function error(string $message, array $context = []): void
    {
        self::log('ERROR', $message, $context);
    }

    public static function debug(string $message, array $context = []): void
    {
        self::log('DEBUG', $message, $context);
    }
}
