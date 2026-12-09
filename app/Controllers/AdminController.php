<?php

declare(strict_types=1);

namespace Mlt\Controllers;

use Mlt\{Auth, Config, Database, HttpException, Repository, Security, View};

final class AdminController
{
    public function handle(string $path, string $method): void
    {
        if ($path === "/admin/login") {
            if (Auth::user()) {
                redirect("/admin");
            }
            $error = "";
            if ($method === "POST") {
                if (Auth::login(text_input("email", 254), text_input("password", 1024))) {
                    redirect("/admin");
                }
                $error = "Неверный e-mail или пароль.";
            }
            View::render("admin/login", ["title" => "Вход в управление", "error" => $error], "auth");
            return;
        }
        $user = Auth::requireUser();
        if ($path === "/admin/homepage") {
            (new HomepageController())->handle($method);
            return;
        }
        if ($path === "/admin/logout" && $method === "POST") {
            Security::audit("auth.logout");
            Auth::logout();
            redirect("/admin/login");
        }
        if ($path === "/admin") {
            $this->render("dashboard", [
                "title" => "Обзор",
                "counts" => Repository::counts(),
                "recent" => Database::all("SELECT * FROM inquiries ORDER BY id DESC LIMIT 5"),
                "activity" => Database::all(
                    "SELECT a.*,u.name FROM audit_log a LEFT JOIN users u ON a.user_id=u.id ORDER BY a.id DESC LIMIT 5",
                ),
            ]);
            return;
        }
        if ($path === "/admin/machines") {
            $this->render("machines", [
                "title" => "Оборудование",
                "archive" => ($_GET["status"] ?? "") === "archived",
                "machines" => Repository::machines(
                    false,
                    is_string($_GET["q"] ?? null) ? mb_substr($_GET["q"], 0, 120) : "",
                    "",
                    ($_GET["status"] ?? "") === "archived",
                ),
            ]);
            return;
        }
        if ($method === "GET" && preg_match('~^/admin/preview/(machines|pages)/(\d+)$~D', $path, $m)) {
            $this->preview($m[1], (int) $m[2]);
            return;
        }
        if (preg_match('~^/admin/machines/(new|\d+)$~D', $path, $m)) {
            $this->machine($m[1] === "new" ? 0 : (int) $m[1], $method);
            return;
        }
        if ($path === "/admin/pages") {
            $this->render("pages", [
                "title" => "Страницы",
                "archive" => ($_GET["status"] ?? "") === "archived",
                "pages" => Repository::pages(($_GET["status"] ?? "") === "archived"),
            ]);
            return;
        }
        if (preg_match('~^/admin/pages/(new|\d+)$~D', $path, $m)) {
            $this->page($m[1] === "new" ? 0 : (int) $m[1], $method);
            return;
        }
        if ($path === "/admin/media") {
            $this->media($method);
            return;
        }
        if ($path === "/admin/inquiries") {
            $this->render("inquiries", [
                "title" => "Запросы",
                "inquiries" => Database::all("SELECT * FROM inquiries ORDER BY id DESC"),
            ]);
            return;
        }
        if (preg_match('~^/admin/inquiries/(\d+)$~D', $path, $m)) {
            $this->inquiry((int) $m[1], $method);
            return;
        }
        if ($path === "/admin/settings") {
            $this->settings($method);
            return;
        }
        if ($path === "/admin/security") {
            $this->security($method);
            return;
        }
        if ($path === "/admin/backup" && $method === "POST") {
            Auth::requireUser(true);
            $this->backup();
            return;
        }
        if ($path === "/admin/account") {
            $this->account($method);
            return;
        }
        throw new HttpException(404, "Страница управления не найдена.");
    }
    private function render(string $view, array $data): void
    {
        View::render("admin/" . $view, $data + ["user" => Auth::requireUser()], "admin");
    }
    private function preview(string $type, int $id): void
    {
        if ($type === "machines") {
            $machine = Repository::machine($id);
            if (!$machine) {
                throw new HttpException(404, "Машина не найдена.");
            }
            $gallery = [];
            foreach ($machine["gallery"] as $mid) {
                $image = Database::one("SELECT * FROM media WHERE id=?", [(int) $mid]);
                if ($image) {
                    $gallery[] = $image;
                }
            }
            View::render("site/machine", [
                "title" => $machine["title"],
                "description" => $machine["excerpt"],
                "machine" => $machine,
                "gallery" => $gallery,
            ]);
        } else {
            $page = Database::one("SELECT * FROM pages WHERE id=?", [$id]);
            if (!$page) {
                throw new HttpException(404, "Страница не найдена.");
            }
            View::render("site/page", [
                "title" => $page["title"],
                "description" => $page["subtitle"],
                "page" => $page,
            ]);
        }
    }
    private function machine(int $id, string $method): void
    {
        $machine = $id ? Repository::machine($id) : null;
        if ($id && !$machine) {
            throw new HttpException(404, "Машина не найдена.");
        }
        $errors = [];
        if ($method === "POST") {
            try {
                if (text_input("action", 30) === "archive" && $machine) {
                    $db = Database::connection();
                    $db->beginTransaction();
                    try {
                        Repository::revision("machine", $id, $machine);
                        $n = Database::execute(
                            "UPDATE machines SET status='archived',updated_at=?,version=version+1 WHERE id=? AND version=?",
                            [date("c"), $id, (int) ($_POST["version"] ?? 0)],
                        );
                        if (!$n) {
                            throw new HttpException(
                                409,
                                "Запись изменилась в другой вкладке. Обновите страницу.",
                            );
                        }
                        Security::audit("machine.archive", (string) $id);
                        $db->commit();
                    } catch (\Throwable $e) {
                        $db->rollBack();
                        throw $e;
                    }
                    flash("Машина перемещена в архив.");
                    redirect("/admin/machines");
                }
                $fields = [
                    "slug",
                    "title",
                    "manufacturer",
                    "model",
                    "reference",
                    "category",
                    "year",
                    "availability",
                    "condition_text",
                    "excerpt",
                    "description",
                    "seo_title",
                    "seo_description",
                    "status",
                ];
                $data = [];
                foreach ($fields as $field) {
                    $data[$field] = text_input(
                        $field,
                        in_array($field, ["description"]) ? 16000 : ($field === "excerpt" ? 1000 : 500),
                    );
                }
                if (!Security::safePath($data["slug"])) {
                    throw new HttpException(422, "URL: используйте латинские буквы, цифры и дефис.");
                }
                if ($data["title"] === "") {
                    throw new HttpException(422, "Укажите название машины.");
                }
                if (
                    !in_array($data["status"], ["draft", "published", "archived"], true) ||
                    !in_array($data["availability"], ["available", "reserved", "sold"], true)
                ) {
                    throw new HttpException(422, "Некорректный статус.");
                }
                if (Database::one("SELECT id FROM machines WHERE slug=? AND id!=?", [$data["slug"], $id])) {
                    throw new HttpException(422, "Этот URL уже занят другой машиной.");
                }
                $specs = [];
                foreach (preg_split("/\R/u", text_input("specs", 12000)) ?: [] as $line) {
                    if (trim($line) === "") {
                        continue;
                    }
                    $pair = explode("|", $line, 2);
                    if (count($pair) !== 2 || trim($pair[0]) === "" || trim($pair[1]) === "") {
                        throw new HttpException(
                            422,
                            "Характеристики: одна строка в формате «Параметр | Значение».",
                        );
                    }
                    $specs[] = ["label" => trim($pair[0]), "value" => trim($pair[1])];
                    if (count($specs) > 40) {
                        throw new HttpException(422, "Допустимо не более 40 характеристик.");
                    }
                }
                $gallery = $_POST["gallery"] ?? [];
                if (!is_array($gallery)) {
                    throw new HttpException(422, "Некорректная галерея.");
                }
                $gallery = array_values(array_unique(array_map("intval", array_slice($gallery, 0, 50))));
                foreach ($gallery as $mid) {
                    if (!Database::one("SELECT id FROM media WHERE id=?", [$mid])) {
                        throw new HttpException(422, "Изображение галереи не найдено.");
                    }
                }
                $cover = (int) ($_POST["cover_id"] ?? 0);
                if ($cover && !Database::one("SELECT id FROM media WHERE id=?", [$cover])) {
                    throw new HttpException(422, "Обложка не найдена.");
                }
                $video = (int) text_input("video_id", 12);
                if ($video && !Repository::video($video)) {
                    throw new HttpException(422, "Видео не найдено.");
                }
                $data += [
                    "specs_json" => json_encode($specs, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                    "gallery_json" => json_encode($gallery, JSON_THROW_ON_ERROR),
                    "cover_id" => $cover ?: null,
                    "video_id" => $video ?: null,
                    "featured" => isset($_POST["featured"]) ? 1 : 0,
                    "sort_order" => max(0, min(9999, (int) ($_POST["sort_order"] ?? 0))),
                    "updated_at" => date("c"),
                ];
                $db = Database::connection();
                $db->beginTransaction();
                try {
                    if ($machine) {
                        Repository::revision("machine", $id, $machine);
                        $sets = implode(",", array_map(fn($k) => $k . "=?", array_keys($data)));
                        $n = Database::execute(
                            "UPDATE machines SET " . $sets . ",version=version+1 WHERE id=? AND version=?",
                            [...array_values($data), $id, (int) ($_POST["version"] ?? 0)],
                        );
                        if (!$n) {
                            throw new HttpException(
                                409,
                                "Запись изменилась в другой вкладке. Обновите страницу перед сохранением.",
                            );
                        }
                        if ($machine["slug"] !== $data["slug"]) {
                            Database::execute("DELETE FROM redirects WHERE from_path=?", [
                                "/maschinen/" . $data["slug"],
                            ]);
                            Database::execute(
                                "INSERT INTO redirects(from_path,to_path) VALUES (?,?) ON CONFLICT(from_path) DO UPDATE SET to_path=excluded.to_path",
                                ["/maschinen/" . $machine["slug"], "/maschinen/" . $data["slug"]],
                            );
                        }
                    } else {
                        $data["created_at"] = date("c");
                        $cols = implode(",", array_keys($data));
                        Database::execute(
                            "INSERT INTO machines(" .
                                $cols .
                                ") VALUES (" .
                                implode(",", array_fill(0, count($data), "?")) .
                                ")",
                            array_values($data),
                        );
                        $id = Database::id();
                    }
                    Security::audit("machine.save", (string) $id);
                    $db->commit();
                } catch (\Throwable $e) {
                    $db->rollBack();
                    throw $e;
                }
                flash("Изменения сохранены.");
                redirect("/admin/machines/" . $id);
            } catch (HttpException $e) {
                http_response_code($e->status);
                $errors[] = $e->getMessage();
            }
        }
        $this->render("machine-edit", [
            "title" => $id ? "Редактирование машины" : "Новая машина",
            "machine" => $machine,
            "media" => Repository::media(),
            "errors" => $errors,
            "revisions" => $id
                ? Database::all(
                    "SELECT r.created_at,u.name FROM revisions r LEFT JOIN users u ON r.user_id=u.id WHERE entity_type='machine' AND entity_id=? ORDER BY r.id DESC LIMIT 5",
                    [$id],
                )
                : [],
        ]);
    }
    private function page(int $id, string $method): void
    {
        $page = $id ? Database::one("SELECT * FROM pages WHERE id=?", [$id]) : null;
        if ($id && !$page) {
            throw new HttpException(404, "Страница не найдена.");
        }
        $errors = [];
        if ($method === "POST") {
            try {
                $slug = text_input("slug", 120);
                $title = text_input("title", 240);
                $state = text_input("status", 20);
                if (
                    !Security::safePath($slug) ||
                    in_array(
                        $slug,
                        ["admin", "assets", "media", "maschinen", "kontakt", "anfrage-erhalten"],
                        true,
                    )
                ) {
                    throw new HttpException(422, "Недопустимый URL страницы.");
                }
                if ($title === "" || !in_array($state, ["draft", "published", "archived"], true)) {
                    throw new HttpException(422, "Проверьте название и статус.");
                }
                if (Database::one("SELECT id FROM pages WHERE slug=? AND id!=?", [$slug, $id])) {
                    throw new HttpException(422, "Такой URL уже существует.");
                }
                $image = (int) ($_POST["image_id"] ?? 0);
                if ($image && !Database::one("SELECT id FROM media WHERE id=?", [$image])) {
                    throw new HttpException(422, "Изображение не найдено.");
                }
                $values = [
                    $slug,
                    $title,
                    text_input("subtitle", 800),
                    text_input("body", 30000),
                    $image ?: null,
                    $state,
                    text_input("seo_title", 240),
                    text_input("seo_description", 500),
                    date("c"),
                ];
                $db = Database::connection();
                $db->beginTransaction();
                try {
                    if ($page) {
                        Repository::revision("page", $id, $page);
                        $n = Database::execute(
                            "UPDATE pages SET slug=?,title=?,subtitle=?,body=?,image_id=?,status=?,seo_title=?,seo_description=?,updated_at=?,version=version+1 WHERE id=? AND version=?",
                            [...$values, $id, (int) ($_POST["version"] ?? 0)],
                        );
                        if (!$n) {
                            throw new HttpException(409, "Страница изменилась. Обновите вкладку.");
                        }
                        if ($slug !== $page["slug"]) {
                            Database::execute("DELETE FROM redirects WHERE from_path=?", ["/" . $slug]);
                            Database::execute(
                                "INSERT INTO redirects(from_path,to_path) VALUES (?,?) ON CONFLICT(from_path) DO UPDATE SET to_path=excluded.to_path",
                                ["/" . $page["slug"], "/" . $slug],
                            );
                        }
                    } else {
                        Database::execute(
                            "INSERT INTO pages(slug,title,subtitle,body,image_id,status,seo_title,seo_description,updated_at,created_at) VALUES (?,?,?,?,?,?,?,?,?,?)",
                            [...$values, date("c")],
                        );
                        $id = Database::id();
                    }
                    Security::audit("page.save", (string) $id);
                    $db->commit();
                } catch (\Throwable $e) {
                    $db->rollBack();
                    throw $e;
                }
                flash("Страница сохранена.");
                redirect("/admin/pages/" . $id);
            } catch (HttpException $e) {
                http_response_code($e->status);
                $errors[] = $e->getMessage();
            }
        }
        $this->render("page-edit", [
            "title" => $id ? "Редактирование страницы" : "Новая страница",
            "page" => $page,
            "media" => Repository::media(),
            "errors" => $errors,
        ]);
    }
    private function media(string $method): void
    {
        $errors = [];
        if ($method === "POST") {
            try {
                if (text_input("action", 30) === "alt") {
                    Database::execute("UPDATE media SET alt=? WHERE id=?", [
                        text_input("alt", 300),
                        (int) ($_POST["media_id"] ?? 0),
                    ]);
                    Security::audit("media.alt");
                    flash("Описание сохранено.");
                    redirect("/admin/media");
                }
                (new \Mlt\Services\MediaService())->upload($_FILES["image"] ?? [], text_input("alt", 300));
                flash("Изображение загружено и преобразовано в WebP.");
                redirect("/admin/media");
            } catch (HttpException $e) {
                http_response_code($e->status);
                $errors[] = $e->getMessage();
            }
        }
        $this->render("media", ["title" => "Медиатека", "media" => Repository::media(), "errors" => $errors]);
    }
    private function inquiry(int $id, string $method): void
    {
        $inquiry = Database::one("SELECT * FROM inquiries WHERE id=?", [$id]);
        if (!$inquiry) {
            throw new HttpException(404, "Запрос не найден.");
        }
        if ($method === "POST") {
            $status = text_input("status", 30);
            if (!in_array($status, ["new", "processing", "closed", "spam"], true)) {
                throw new HttpException(422, "Недопустимый статус.");
            }
            Database::execute("UPDATE inquiries SET status=?,notes=? WHERE id=?", [
                $status,
                text_input("notes", 10000),
                $id,
            ]);
            Security::audit("inquiry.update", (string) $id);
            flash("Запрос обновлён.");
            redirect("/admin/inquiries/" . $id);
        }
        $this->render("inquiry", ["title" => "Запрос #" . $id, "inquiry" => $inquiry]);
    }
    private function settings(string $method): void
    {
        Auth::requireUser(true);
        $errors = [];
        if ($method === "POST") {
            try {
                $allowed = [
                    "company",
                    "email",
                    "phone",
                    "mobile",
                    "address",
                    "home_title",
                    "home_description",
                    "hero_title",
                    "hero_description",
                    "accent_color",
                    "seo_suffix",
                ];
                $data = [];
                foreach ($allowed as $key) {
                    $data[$key] = text_input($key, 800);
                }
                if (!filter_var($data["email"], FILTER_VALIDATE_EMAIL)) {
                    throw new HttpException(422, "Проверьте e-mail.");
                }
                if (!preg_match('/^#[a-fA-F0-9]{6}$/D', $data["accent_color"])) {
                    throw new HttpException(422, "Цвет должен иметь формат #00A19B.");
                }
                if ($data["company"] === "" || $data["hero_title"] === "") {
                    throw new HttpException(422, "Укажите название и заголовок.");
                }
                $db = Database::connection();
                $db->beginTransaction();
                try {
                    foreach ($data as $k => $v) {
                        Database::execute(
                            "INSERT INTO settings(key,value) VALUES (?,?) ON CONFLICT(key) DO UPDATE SET value=excluded.value",
                            [$k, $v],
                        );
                    }
                    Security::audit("settings.update");
                    $db->commit();
                } catch (\Throwable $e) {
                    $db->rollBack();
                    throw $e;
                }
                flash("Настройки обновлены.");
                redirect("/admin/settings");
            } catch (HttpException $e) {
                http_response_code($e->status);
                $errors[] = $e->getMessage();
            }
        }
        $this->render("settings", [
            "title" => "Настройки сайта",
            "settings" => Repository::settings(),
            "errors" => $errors,
        ]);
    }
    private function account(string $method): void
    {
        $user = Auth::requireUser();
        $errors = [];
        if ($method === "POST") {
            try {
                $record = Database::one("SELECT * FROM users WHERE id=?", [$user["id"]]);
                $password = text_input("password", 1024);
                if (!password_verify(text_input("current_password", 1024), $record["password_hash"])) {
                    throw new HttpException(422, "Текущий пароль неверен.");
                }
                if (
                    mb_strlen($password) < 14 ||
                    strlen($password) > 72 ||
                    $password !== text_input("password_confirm", 1024)
                ) {
                    throw new HttpException(
                        422,
                        "Новый пароль: минимум 14 символов, максимум 72 байта. Подтверждение должно совпадать.",
                    );
                }
                Database::execute(
                    "UPDATE users SET password_hash=?,session_version=session_version+1 WHERE id=?",
                    [password_hash($password, PASSWORD_DEFAULT), $user["id"]],
                );
                Security::audit("auth.password_changed");
                Auth::logout();
                flash("Пароль изменён. Войдите заново.");
                redirect("/admin/login");
            } catch (HttpException $e) {
                http_response_code($e->status);
                $errors[] = $e->getMessage();
            }
        }
        $this->render("account", ["title" => "Мой аккаунт", "errors" => $errors]);
    }
    private function security(string $method): void
    {
        Auth::requireUser(true);
        $errors = [];
        if ($method === "POST") {
            try {
                if (text_input("action", 30) === "mail_test") {
                    if (!Security::throttle("mail-test:" . Auth::requireUser(true)["id"], 1, 60)) throw new HttpException(429, "Повторная проверка почты доступна через минуту.");
                    $sent = (new \Mlt\Services\NotificationService())->sendTest();
                    Security::audit($sent ? "mail.test_submitted" : "mail.test_failed");
                    flash($sent ? "Тестовое письмо передано почтовому серверу. Проверьте info@mlt-lifestyle.com." : "Почтовый сервер не принял тестовое письмо. Обращения по-прежнему доступны во входящих CMS.", $sent ? "success" : "error");
                    redirect("/admin/security");
                }
                if (text_input("action", 30) === "toggle_user") {
                    $id = (int) ($_POST["user_id"] ?? 0);
                    $editor = Database::one("SELECT id,active FROM users WHERE id=? AND role='editor'", [
                        $id,
                    ]);
                    if (!$editor) {
                        throw new HttpException(422, "Можно изменять доступ только редакторов.");
                    }
                    Database::execute(
                        "UPDATE users SET active=?,session_version=session_version+1 WHERE id=?",
                        [$editor["active"] ? 0 : 1, $id],
                    );
                    Security::audit($editor["active"] ? "user.disabled" : "user.enabled", (string) $id);
                    flash(
                        $editor["active"]
                            ? "Доступ редактора отключён. Сессии завершены."
                            : "Доступ редактора включён.",
                    );
                    redirect("/admin/security");
                }
                $name = text_input("name", 100);
                $email = text_input("email", 254);
                $password = text_input("password", 1024);
                if (
                    $name === "" ||
                    !filter_var($email, FILTER_VALIDATE_EMAIL) ||
                    strlen($password) < 14 ||
                    strlen($password) > 72
                ) {
                    throw new HttpException(422, "Укажите имя, e-mail и пароль от 14 символов.");
                }
                if (Database::one("SELECT id FROM users WHERE email=?", [$email])) {
                    throw new HttpException(422, "Пользователь уже существует.");
                }
                Database::execute(
                    "INSERT INTO users(name,email,password_hash,role,created_at) VALUES (?,?,?,'editor',?)",
                    [$name, $email, password_hash($password, PASSWORD_DEFAULT), date("c")],
                );
                Security::audit("user.created", $email);
                flash("Редактор добавлен.");
                redirect("/admin/security");
            } catch (HttpException $e) {
                http_response_code($e->status);
                $errors[] = $e->getMessage();
            }
        }
        $this->render("security", [
            "title" => "Безопасность",
            "users" => Database::all("SELECT id,name,email,role,active,last_login FROM users"),
            "events" => Database::all(
                "SELECT a.*,u.name FROM audit_log a LEFT JOIN users u ON a.user_id=u.id ORDER BY a.id DESC LIMIT 50",
            ),
            "errors" => $errors,
        ]);
    }
    private function backup(): void
    {
        $zip = new \ZipArchive();
        $name =
            Config::storage() .
            "/backups/backup-" .
            date("Ymd-His") .
            "-" .
            bin2hex(random_bytes(4)) .
            ".zip";
        $dbfile = Config::storage() . "/backups/snapshot-" . bin2hex(random_bytes(8)) . ".sqlite";
        Database::connection()->exec("VACUUM INTO " . Database::connection()->quote($dbfile));
        if ($zip->open($name, \ZipArchive::CREATE) !== true) {
            throw new HttpException(500, "Не удалось создать резервную копию.");
        }
        try {
            $zip->addFile($dbfile, "catalog.sqlite");
            foreach (glob(Config::storage() . "/media/*.webp") ?: [] as $file) {
                $zip->addFile($file, "media/" . basename($file));
            }
            foreach (glob(Config::storage() . "/videos/*.mp4") ?: [] as $file) {
                $zip->addFile($file, "videos/" . basename($file));
            }
            $zip->addFromString(
                "README.txt",
                "MLT data backup. Contains database and media. Keep private. Restore only with the matching application version.",
            );
            $zip->close();
        } finally {
            if (is_file($dbfile)) {
                unlink($dbfile);
            }
        }
        Security::audit("backup.download");
        header("Content-Type: application/zip");
        header('Content-Disposition: attachment; filename="mlt-backup-' . date("Y-m-d") . '.zip"');
        header("Content-Length: " . filesize($name));
        readfile($name);
    }
}
