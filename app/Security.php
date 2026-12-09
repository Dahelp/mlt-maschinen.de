<?php

declare(strict_types=1);

namespace Mlt;

final class Security
{
    public static function start(): void
    {
        $remote = $_SERVER["REMOTE_ADDR"] ?? "";
        $host = strtolower(explode(":", $_SERVER["HTTP_HOST"] ?? "")[0]);
        if (!in_array($host, Config::get("allowed_hosts", []), true)) {
            throw new HttpException(400, "Unknown host.");
        }
        if (Config::get("local_only", true) && !in_array($remote, ["127.0.0.1", "::1"], true)) {
            throw new HttpException(403, "Local access only.");
        }
        $secure = !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off";
        if (!Config::local() && (!$secure || strlen((string) Config::get("app_key")) < 32)) {
            throw new HttpException(503, "Secure configuration required.");
        }
        header(
            "Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; font-src 'self'; connect-src 'self'; frame-src 'none'; frame-ancestors 'none'; object-src 'none'; base-uri 'self'; form-action 'self'",
        );
        header("X-Content-Type-Options: nosniff");
        header("X-Frame-Options: DENY");
        header("Referrer-Policy: strict-origin-when-cross-origin");
        header("Permissions-Policy: camera=(), microphone=(), geolocation=()");
        if ($secure) {
            header("Strict-Transport-Security: max-age=31536000");
        }
        if (Config::local() || str_starts_with($_SERVER["REQUEST_URI"] ?? "", "/admin")) {
            header("X-Robots-Tag: noindex, nofollow");
        }
        if (strlen($_SERVER["REQUEST_URI"] ?? "") > 4096) {
            throw new HttpException(414, "URL too long.");
        }
        if ((int) ($_SERVER["CONTENT_LENGTH"] ?? 0) > 24 * 1024 * 1024) {
            throw new HttpException(413, "Request too large.");
        }
        $sessionDir = Config::storage() . "/sessions";
        if (!is_dir($sessionDir)) {
            mkdir($sessionDir, 0700, true);
        }
        session_save_path($sessionDir);
        ini_set("session.use_strict_mode", "1");
        ini_set("session.use_only_cookies", "1");
        session_name("mlt_session");
        session_set_cookie_params([
            "lifetime" => 0,
            "path" => "/",
            "secure" => $secure,
            "httponly" => true,
            "samesite" => "Strict",
        ]);
        session_start();
        header("Cache-Control: no-store, private");
        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            $origin = $_SERVER["HTTP_ORIGIN"] ?? "";
            if ($origin !== "" && rtrim($origin, "/") !== Config::base()) {
                throw new HttpException(403, "Origin rejected.");
            }
            $token = $_POST["_csrf"] ?? "";
            if (!is_string($token) || !hash_equals(self::token(), $token)) {
                throw new HttpException(419, "Сессия формы истекла. Обновите страницу.");
            }
        }
    }
    public static function token(): string
    {
        return $_SESSION["_csrf"] ??= bin2hex(random_bytes(32));
    }
    public static function fingerprint(string $context): string
    {
        return hash_hmac("sha256", $context, (string) Config::get("app_key"));
    }
    public static function throttle(string $key, int $limit, int $seconds): bool
    {
        $key = self::fingerprint($key);
        $cutoff = time() - $seconds;
        $db = Database::connection();
        $db->exec("BEGIN IMMEDIATE");
        try {
            Database::execute("DELETE FROM rate_limits WHERE created_at < ?", [time() - 86400]);
            $count =
                (int) (Database::one(
                    "SELECT COUNT(*) AS n FROM rate_limits WHERE bucket=? AND created_at>=?",
                    [$key, $cutoff],
                )["n"] ?? 0);
            if ($count >= $limit) {
                $db->exec("COMMIT");
                return false;
            }
            Database::execute("INSERT INTO rate_limits(bucket,created_at) VALUES (?,?)", [$key, time()]);
            $db->exec("COMMIT");
            return true;
        } catch (\Throwable $e) {
            $db->exec("ROLLBACK");
            throw $e;
        }
    }
    public static function audit(string $action, string $entity = ""): void
    {
        Database::execute("INSERT INTO audit_log(user_id,action,entity,created_at) VALUES (?,?,?,?)", [
            $_SESSION["user_id"] ?? null,
            $action,
            mb_substr($entity, 0, 180),
            date("c"),
        ]);
    }
    public static function safePath(string $slug): bool
    {
        return (bool) preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug) && strlen($slug) <= 120;
    }
}
