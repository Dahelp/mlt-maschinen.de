<?php

declare(strict_types=1);

namespace Mlt;

final class Repository
{
    private static ?array $settings = null;
    public static function settings(): array
    {
        if (self::$settings === null) {
            self::$settings = array_column(Database::all("SELECT key,value FROM settings"), "value", "key");
        }
        return self::$settings;
    }
    public static function machines(
        bool $public = true,
        string $search = "",
        string $category = "",
        bool $archive = false,
    ): array {
        $where = $public ? "status='published'" : ($archive ? "status='archived'" : "status!='archived'");
        $params = [];
        if ($search !== "") {
            $where .= " AND (title LIKE ? OR manufacturer LIKE ? OR model LIKE ? OR reference LIKE ?)";
            array_push($params, ...array_fill(0, 4, "%" . $search . "%"));
        }
        if ($category !== "") {
            $where .= " AND category=?";
            $params[] = $category;
        }
        return array_map(
            [self::class, "decodeMachine"],
            Database::all(
                "SELECT * FROM machines WHERE " . $where . " ORDER BY sort_order,id",
                $params,
            ),
        );
    }
    public static function machine(int $id): ?array
    {
        $m = Database::one("SELECT * FROM machines WHERE id=?", [$id]);
        return $m ? self::decodeMachine($m) : null;
    }
    public static function featuredMachines(int $limit = 3): array
    {
        return array_map(
            [self::class, "decodeMachine"],
            Database::all(
                "SELECT * FROM machines WHERE status='published' AND featured=1 ORDER BY home_order,sort_order,id LIMIT ?",
                [max(1, min(12, $limit))],
            ),
        );
    }
    public static function videos(): array
    {
        return Database::all("SELECT * FROM videos ORDER BY id");
    }
    public static function video(?int $id): ?array
    {
        return $id
            ? Database::one(
                "SELECT v.*,m.slug machine_slug,m.title machine_title FROM videos v LEFT JOIN machines m ON m.video_id=v.id AND m.status='published' WHERE v.id=? ORDER BY m.id LIMIT 1",
                [$id],
            )
            : null;
    }
    public static function decodeMachine(array $row): array
    {
        $row["specs"] = json_decode($row["specs_json"], true) ?: [];
        $row["gallery"] = json_decode($row["gallery_json"], true) ?: [];
        return $row;
    }
    public static function media(): array
    {
        return Database::all("SELECT * FROM media ORDER BY id DESC");
    }
    public static function pages(bool $archive = false): array
    {
        return Database::all(
            "SELECT * FROM pages WHERE status" . ($archive ? "='archived'" : "!='archived'") . " ORDER BY id",
        );
    }
    public static function counts(): array
    {
        return [
            "machines" => (int) Database::one("SELECT COUNT(*) n FROM machines WHERE status='published'")[
                "n"
            ],
            "drafts" => (int) Database::one("SELECT COUNT(*) n FROM machines WHERE status='draft'")["n"],
            "inquiries" => (int) Database::one("SELECT COUNT(*) n FROM inquiries WHERE status='new'")["n"],
            "media" => (int) Database::one("SELECT COUNT(*) n FROM media")["n"],
        ];
    }
    public static function revision(string $type, int $id, array $data): void
    {
        Database::execute(
            "INSERT INTO revisions(entity_type,entity_id,data_json,user_id,created_at) VALUES (?,?,?,?,?)",
            [
                $type,
                $id,
                json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                $_SESSION["user_id"] ?? null,
                date("c"),
            ],
        );
    }
}
