<?php

declare(strict_types=1);

namespace Mlt;

final class Auth
{
    public static function user(): ?array
    {
        if (empty($_SESSION["user_id"])) {
            return null;
        }
        if (
            time() - ($_SESSION["last_activity"] ?? 0) > 1800 ||
            time() - ($_SESSION["authenticated_at"] ?? 0) > 28800
        ) {
            self::logout();
            return null;
        }
        $user = Database::one(
            "SELECT id,name,email,role,session_version FROM users WHERE id=? AND active=1",
            [$_SESSION["user_id"]],
        );
        if (!$user || $user["session_version"] !== ($_SESSION["session_version"] ?? null)) {
            self::logout();
            return null;
        }
        $_SESSION["last_activity"] = time();
        return $user;
    }
    public static function requireUser(bool $owner = false): array
    {
        $user = self::user();
        if (!$user) {
            redirect("/admin/login");
        }
        if ($owner && $user["role"] !== "owner") {
            throw new HttpException(403, "Нужны права владельца.");
        }
        return $user;
    }
    public static function login(string $email, string $password): bool
    {
        $ip = $_SERVER["REMOTE_ADDR"] ?? "local";
        if (
            !Security::throttle("login-ip:" . $ip, 20, 900) ||
            !Security::throttle("login-account:" . mb_strtolower($email), 8, 900)
        ) {
            throw new HttpException(429, "Слишком много попыток. Повторите через 15 минут.");
        }
        $user = Database::one("SELECT * FROM users WHERE email=? COLLATE NOCASE AND active=1", [
            trim($email),
        ]);
        $dummy = '$2y$12$IEQq7FuRt7I1T/WIarD/luf4cZahovFTEK8kzB9F/rfe8AaBIg4Q6';
        if (!password_verify($password, $user["password_hash"] ?? $dummy) || !$user) {
            Security::audit("auth.failed");
            return false;
        }
        if (password_needs_rehash($user["password_hash"], PASSWORD_DEFAULT)) {
            Database::execute("UPDATE users SET password_hash=? WHERE id=?", [
                password_hash($password, PASSWORD_DEFAULT),
                $user["id"],
            ]);
        }
        session_regenerate_id(true);
        $_SESSION = [
            "user_id" => $user["id"],
            "session_version" => $user["session_version"],
            "authenticated_at" => time(),
            "last_activity" => time(),
            "_csrf" => bin2hex(random_bytes(32)),
        ];
        Database::execute("UPDATE users SET last_login=? WHERE id=?", [date("c"), $user["id"]]);
        Security::audit("auth.login");
        return true;
    }
    public static function logout(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }
}
