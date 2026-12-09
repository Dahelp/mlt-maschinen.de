<?php
declare(strict_types=1);
namespace Mlt\Controllers;
use Mlt\{Auth, Database, HttpException, Repository, Security, View};

final class HomepageController
{
    public function handle(string $method): void
    {
        $user = Auth::requireUser();
        $machines = Repository::machines(false);
        $errors = [];
        if ($method === "POST") {
            try {
                $title = text_input("hero_title", 240);
                $description = text_input("hero_description", 800);
                $hero = text_input("hero_media_id", 12);
                $alt = text_input("hero_image_alt", 300);
                $limit = text_input("home_product_limit", 2);
                $video = text_input("home_video_id", 12);
                if ($title === "" || $alt === "") {
                    throw new HttpException(422, "Укажите заголовок и описание изображения баннера.");
                }
                if (!ctype_digit($hero) || !Database::one("SELECT id FROM media WHERE id=?", [(int) $hero])) {
                    throw new HttpException(422, "Выберите изображение баннера из медиатеки.");
                }
                if (!in_array($limit, ["3", "6", "9", "12"], true)) {
                    throw new HttpException(422, "Выберите количество товаров.");
                }
                if (
                    !ctype_digit($video) ||
                    ((int) $video && !Database::one("SELECT id FROM videos WHERE id=?", [(int) $video]))
                ) {
                    throw new HttpException(422, "Видео не найдено.");
                }
                $selected = $_POST["featured_ids"] ?? [];
                $orders = $_POST["home_order"] ?? [];
                $versions = $_POST["versions"] ?? [];
                if (
                    !is_array($selected) ||
                    !is_array($orders) ||
                    !is_array($versions) ||
                    count($selected) > 500 ||
                    count($orders) > 500
                ) {
                    throw new HttpException(422, "Некорректный список машин.");
                }
                $known = array_column($machines, "id");
                foreach ($selected as $id) {
                    if (!is_scalar($id) || !ctype_digit((string) $id) || !in_array((int) $id, $known, true)) {
                        throw new HttpException(422, "Неизвестная машина в подборке.");
                    }
                }
                $selected = array_map("intval", $selected);
                $db = Database::connection();
                $db->beginTransaction();
                try {
                    $current =
                        Database::one("SELECT value FROM settings WHERE key='home_settings_version'")[
                            "value"
                        ] ?? "1";
                    if (text_input("settings_version", 12) !== $current) {
                        throw new HttpException(
                            409,
                            "Главная страница изменена в другой вкладке. Обновите страницу.",
                        );
                    }
                    foreach ($machines as $machine) {
                        $id = $machine["id"];
                        $order = $orders[$id] ?? "";
                        $version = $versions[$id] ?? "";
                        if (
                            !is_scalar($order) ||
                            !ctype_digit((string) $order) ||
                            (int) $order > 9999 ||
                            !is_scalar($version) ||
                            !ctype_digit((string) $version)
                        ) {
                            throw new HttpException(422, "Порядок должен быть числом от 0 до 9999.");
                        }
                        $featured = in_array($id, $selected, true) ? 1 : 0;
                        if ($featured !== $machine["featured"] || (int) $order !== $machine["home_order"]) {
                            $count = Database::execute(
                                "UPDATE machines SET featured=?,home_order=?,version=version+1,updated_at=? WHERE id=? AND version=?",
                                [$featured, (int) $order, date("c"), $id, (int) $version],
                            );
                            if (!$count) {
                                throw new HttpException(
                                    409,
                                    "Одна из машин изменилась. Обновите страницу перед сохранением.",
                                );
                            }
                        }
                    }
                    $values = [
                        "hero_title" => $title,
                        "hero_description" => $description,
                        "hero_media_id" => $hero,
                        "hero_image_alt" => $alt,
                        "home_product_limit" => $limit,
                        "home_video_id" => $video,
                        "show_home_video" =>
                            isset($_POST["show_home_video"]) && ((int) $video) > 0 ? "1" : "0",
                        "home_settings_version" => (string) ((int) $current + 1),
                    ];
                    foreach ($values as $key => $value) {
                        Database::execute(
                            "INSERT INTO settings(key,value) VALUES (?,?) ON CONFLICT(key) DO UPDATE SET value=excluded.value",
                            [$key, $value],
                        );
                    }
                    Security::audit("homepage.update");
                    $db->commit();
                } catch (\Throwable $error) {
                    $db->rollBack();
                    throw $error;
                }
                flash("Главная страница обновлена.");
                redirect("/admin/homepage");
            } catch (HttpException $error) {
                http_response_code($error->status);
                $errors[] = $error->getMessage();
            };
        }
        View::render(
            "admin/homepage",
            [
                "title" => "Главная страница",
                "user" => $user,
                "machines" => $machines,
                "media" => Repository::media(),
                "videos" => Repository::videos(),
                "settings" => Repository::settings(),
                "errors" => $errors,
            ],
            "admin",
        );
    }
}
