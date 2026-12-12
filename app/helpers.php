<?php

declare(strict_types=1);
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
}
function redirect(string $path, int $status = 303): never
{
    if (!str_starts_with($path, "/") || str_starts_with($path, "//")) {
        throw new \InvalidArgumentException("Internal redirect required");
    }
    header("Location: " . $path, true, $status);
    exit();
}
function csrf(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(\Mlt\Security::token()) . '">';
}
function flash(?string $message = null, string $kind = "success"): ?array
{
    if ($message !== null) {
        $_SESSION["flash"] = ["text" => $message, "kind" => $kind];
        return null;
    }
    $v = $_SESSION["flash"] ?? null;
    unset($_SESSION["flash"]);
    return $v;
}
function icon(string $name, string $class = ""): string
{
    if (!preg_match('/^[a-z0-9-]+$/D', $name)) {
        return "";
    }
    return '<svg class="icon ' .
        e($class) .
        '" width="20" height="20" aria-hidden="true"><use href="/assets/icons.svg#' .
        e($name) .
        '"></use></svg>';
}
function telephone(string $number): string
{
    return preg_replace("/[^+\d]/", "", str_replace("(0)", "", $number));
}
function setting(string $key, string $fallback = ""): string
{
    return \Mlt\Repository::settings()[$key] ?? $fallback;
}
function media_url(?int $id): string
{
    return $id ? "/media/" . $id : "/assets/no-image.svg";
}
function blocks(string $text): string
{
    return implode(
        "",
        array_map(
            static fn($v) => "<p>" . nl2br(e(trim($v))) . "</p>",
            array_filter(preg_split("/\R\s*\R/u", $text) ?: []),
        ),
    );
}
function status_label(string $value): string
{
    return [
        "available" => "Auf Anfrage",
        "reserved" => "Reserviert",
        "sold" => "Verkauft",
        "draft" => "Черновик",
        "published" => "Опубликовано",
        "archived" => "В архиве",
    ][$value] ?? $value;
}
function selected(mixed $a, mixed $b): string
{
    return (string) $a === (string) $b ? " selected" : "";
}
function checked(mixed $value): string
{
    return $value ? " checked" : "";
}
function old(string $key, mixed $fallback = ""): mixed
{
    return $_POST[$key] ?? $fallback;
}
function text_input(string $key, int $max = 5000): string
{
    $value = $_POST[$key] ?? "";
    if (!is_string($value) || mb_strlen($value) > $max || str_contains($value, "\0")) {
        throw new \Mlt\HttpException(422, "Проверьте поле: " . $key);
    }
    return trim($value);
}
function date_label(?string $value): string
{
    return $value ? date("d.m.Y H:i", strtotime($value)) : "";
}
