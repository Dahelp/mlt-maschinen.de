<?php

declare(strict_types=1);

namespace Mlt\Controllers;

use Mlt\{Config, Database, HttpException, Repository, Security, View};

final class SiteController
{
    public function home(): void
    {
        View::render("site/home", [
            "title" => setting("home_title"),
            "description" => setting("home_description"),
            "machines" => Repository::featuredMachines((int) setting("home_product_limit", "3")),
            "servicePage" => Database::one(
                "SELECT p.image_id,m.alt AS image_alt,m.width AS image_width,m.height AS image_height FROM pages p LEFT JOIN media m ON m.id=p.image_id WHERE p.slug=? AND p.status='published'",
                ["service"],
            ),
            "video" =>
                setting("show_home_video", "0") === "1"
                    ? Repository::video((int) setting("home_video_id"))
                    : null,
        ]);
    }
    public function catalog(): void
    {
        $query = is_string($_GET["q"] ?? null) ? mb_substr(trim($_GET["q"]), 0, 120) : "";
        $category = is_string($_GET["kategorie"] ?? null) ? mb_substr($_GET["kategorie"], 0, 100) : "";
        $categories = array_column(
            Database::all(
                "SELECT DISTINCT category FROM machines WHERE status='published' ORDER BY category",
            ),
            "category",
        );
        View::render("site/catalog", [
            "title" => "Gebrauchtmaschinen für Ihre Produktion",
            "description" =>
                "Geprüfte Maschinen für die Milch-, Lebensmittel- und Verpackungsindustrie. Entdecken Sie das Sortiment von MLT in Dresden.",
            "machines" => Repository::machines(true, $query, $category),
            "query" => $query,
            "category" => $category,
            "categories" => $categories,
        ]);
    }
    public function machine(string $slug): void
    {
        $row = Database::one("SELECT * FROM machines WHERE slug=? AND status='published'", [$slug]);
        if (!$row) {
            $redirect = Database::one("SELECT to_path FROM redirects WHERE from_path=?", [
                "/maschinen/" . $slug,
            ]);
            if ($redirect) {
                redirect($redirect["to_path"], 301);
            }
            throw new HttpException(404, "Diese Maschine ist nicht verfügbar.");
        }
        $machine = Repository::decodeMachine($row);
        $gallery = [];
        foreach ($machine["gallery"] as $id) {
            $media = Database::one("SELECT * FROM media WHERE id=?", [(int) $id]);
            if ($media) {
                $gallery[] = $media;
            }
        }
        View::render("site/machine", [
            "title" => $machine["seo_title"] ?: $machine["title"],
            "description" => $machine["seo_description"] ?: $machine["excerpt"],
            "machine" => $machine,
            "gallery" => $gallery,
            "video" => Repository::video($machine["video_id"] ?? null),
        ]);
    }
    public function page(string $slug): void
    {
        $page = Database::one("SELECT * FROM pages WHERE slug=? AND status='published'", [$slug]);
        if (!$page) {
            throw new HttpException(404, "Diese Seite wurde nicht gefunden.");
        }
        View::render("site/page", [
            "title" => $page["seo_title"] ?: $page["title"],
            "description" => $page["seo_description"] ?: $page["subtitle"],
            "page" => $page,
        ]);
    }
    public function contact(bool $submit = false): void
    {
        $id = (int) ($submit ? $_POST["machine_id"] ?? 0 : $_GET["maschine"] ?? 0);
        $machine = $id ? Repository::machine($id) : null;
        if ($machine && $machine["status"] !== "published") {
            $machine = null;
        }
        $errors = [];
        if ($submit) {
            if (!Security::throttle("contact:" . ($_SERVER["REMOTE_ADDR"] ?? ""), 12, 3600)) {
                throw new HttpException(
                    429,
                    "Bitte versuchen Sie es später erneut oder kontaktieren Sie uns telefonisch.",
                );
            }
            $issued = text_input("_issued", 20);
            $signature = text_input("_signature", 128);
            if (
                !hash_equals(hash_hmac("sha256", $issued, Security::token()), $signature) ||
                !ctype_digit($issued) ||
                time() - (int) $issued > 7200 ||
                time() - (int) $issued < 2
            ) {
                $errors[] = "Bitte laden Sie das Formular neu und versuchen Sie es erneut.";
            }
            $name = text_input("name", 120);
            $email = text_input("email", 254);
            $phone = text_input("phone", 80);
            $message = text_input("message", 8000);
            if ($name === "" || mb_strlen($name) < 2) {
                $errors[] = "Bitte geben Sie Ihren Namen ein.";
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = "Bitte geben Sie eine gültige E-Mail-Adresse ein.";
            }
            if (mb_strlen($message) < 10) {
                $errors[] = "Bitte beschreiben Sie Ihre Anfrage mit mindestens 10 Zeichen.";
            }
            if (empty($_POST["privacy"])) {
                $errors[] = "Bitte bestätigen Sie den Datenschutzhinweis.";
            }
            if (!$errors) {
                if (text_input("website", 200) === "") {
                    Database::execute(
                        "INSERT INTO inquiries(machine_id,machine_title,name,email,phone,message,created_at) VALUES (?,?,?,?,?,?,?)",
                        [
                            $machine["id"] ?? null,
                            $machine["title"] ?? "",
                            $name,
                            $email,
                            $phone,
                            $message,
                            date("c"),
                        ],
                    );
                    (new \Mlt\Services\NotificationService())->deliver(Database::id());
                }
                redirect("/anfrage-erhalten");
            }
        }
        View::render("site/contact", [
            "title" => "Kontakt zu MLT Maschinenhandel",
            "description" =>
                "Sprechen Sie mit uns über gebrauchte Lebensmittelmaschinen, Service und Maschinenankauf.",
            "machine" => $machine,
            "errors" => $errors,
        ]);
    }
    public function media(int $id): void
    {
        $media = Database::one("SELECT * FROM media WHERE id=?", [$id]);
        if (!$media || !preg_match('/^[a-f0-9]{32}\.webp$/D', $media["filename"])) {
            throw new HttpException(404, "Bild nicht gefunden.");
        }
        $file = Config::storage() . "/media/" . $media["filename"];
        if (!is_file($file)) {
            throw new HttpException(404, "Bild nicht gefunden.");
        }
        header("Content-Type: image/webp");
        header("Cache-Control: public, max-age=86400");
        header("Content-Length: " . filesize($file));
        if ($_SERVER["REQUEST_METHOD"] !== "HEAD") {
            readfile($file);
        }
    }
    public function sitemap(): void
    {
        header("Content-Type: application/xml; charset=utf-8");
        echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        $paths = ["/", "/maschinen", "/kontakt"];
        foreach (Repository::machines() as $m) {
            $paths[] = "/maschinen/" . $m["slug"];
        }
        foreach (Repository::pages() as $p) {
            if ($p["status"] === "published") {
                $paths[] = "/" . $p["slug"];
            }
        }
        foreach ($paths as $p) {
            echo "<url><loc>" . e(Config::base() . $p) . "</loc></url>";
        }
        echo "</urlset>";
    }
    public function theme(): void
    {
        header("Content-Type: text/css; charset=utf-8");
        $accent = setting("accent_color", "#00a19b");
        if (!preg_match('/^#[a-fA-F0-9]{6}$/D', $accent)) {
            $accent = "#00a19b";
        }
        echo ":root{--accent:" . $accent . "}";
    }
}
