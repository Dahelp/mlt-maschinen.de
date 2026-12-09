<?php

declare(strict_types=1);

namespace Mlt;

final class Application
{
    public function handle(): void
    {
        $path = rawurldecode(parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH) ?? "/");
        if (
            str_contains($path, "\0") ||
            str_contains($path, "\\") ||
            preg_match('~(?:^|/)\.\.(?:/|$)~', $path)
        ) {
            throw new HttpException(400, "Invalid path.");
        }
        if ($path === "/de" || $path === "/de/") {
            redirect("/", 301);
        }
        if ($path !== "/" && str_ends_with($path, "/")) {
            redirect(rtrim($path, "/"), 301);
        }
        $method = $_SERVER["REQUEST_METHOD"];
        if (!in_array($method, ["GET", "POST", "HEAD"], true)) {
            throw new HttpException(405, "Method not allowed.");
        }
        if (str_starts_with($path, "/admin")) {
            (new Controllers\AdminController())->handle($path, $method);
            return;
        }
        $site = new Controllers\SiteController();
        if ($path === "/healthz" && in_array($method, ["GET", "HEAD"], true)) {
            Database::one("SELECT 1 AS healthy");
            header("Content-Type: application/json; charset=utf-8");
            header("X-Robots-Tag: noindex, nofollow");
            $release = is_file(ROOT_PATH . "/RELEASE") ? trim(file_get_contents(ROOT_PATH . "/RELEASE")) : "local";
            if ($method !== "HEAD") echo json_encode(["status" => "ok", "release" => $release]);
            return;
        }
        if ($method === "POST") {
            if ($path === "/kontakt") {
                $site->contact(true);
                return;
            }
            throw new HttpException(405, "Method not allowed.");
        }
        if ($path === "/robots.txt") {
            header("Content-Type: text/plain; charset=utf-8");
            echo Config::local()
                ? "User-agent: *\nDisallow: /\n"
                : "User-agent: *\nDisallow: /admin\nDisallow: /previous/\nDisallow: /healthz\nSitemap: " . Config::base() . "/sitemap.xml\n";
            return;
        }
        if ($path === "/sitemap.xml") {
            $site->sitemap();
            return;
        }
        if ($path === "/theme.css") {
            $site->theme();
            return;
        }
        if (preg_match('~^/media/(\d+)$~D', $path, $m)) {
            $site->media((int) $m[1]);
            return;
        }
        if (preg_match('~^/video/(\d+)$~D', $path, $m)) {
            (new Services\VideoService())->stream((int) $m[1]);
            return;
        }
        if ($path === "/") {
            $site->home();
            return;
        }
        if ($path === "/maschinen") {
            $site->catalog();
            return;
        }
        if (preg_match('~^/maschinen/([a-z0-9-]+)$~D', $path, $m)) {
            $site->machine($m[1]);
            return;
        }
        if ($path === "/kontakt") {
            $site->contact();
            return;
        }
        if ($path === "/anfrage-erhalten") {
            View::render("site/thanks", ["title" => "Vielen Dank für Ihre Anfrage"]);
            return;
        }
        $redirect = Database::one("SELECT to_path FROM redirects WHERE from_path=?", [$path]);
        if ($redirect) {
            redirect($redirect["to_path"], 301);
        }
        if (preg_match('~^/([a-z0-9-]+)$~D', $path, $m)) {
            $site->page($m[1]);
            return;
        }
        throw new HttpException(404, "Diese Seite wurde nicht gefunden.");
    }
}
