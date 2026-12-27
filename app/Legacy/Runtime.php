<?php
namespace App\Legacy;
class Runtime {
    public static array $headers = [];
    public static int $status = 200;
    public static function header(string $header, bool $replace = true, int $code = 0): void {
        if (str_contains($header, ':')) {
            [$name, $value] = explode(':', $header, 2);
            self::$headers[strtolower(trim($name))] = trim($value);
            if (strtolower(trim($name)) === 'location') self::$status = $code ?: 302;
        }
        if ($code) self::$status = $code;
    }
    public static function sessionStart(...$args): bool { return true; }
    public static function sessionDestroy(): bool { $_SESSION = []; return true; }
    public static function sessionRegenerate(...$args): bool { request()->session()->regenerate(); return true; }
    public static function status(?int $code = null): int {
        $previous = self::$status;
        if ($code !== null) self::$status = $code;
        return $previous;
    }
}
