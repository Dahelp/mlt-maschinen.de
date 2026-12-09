<?php
declare(strict_types=1);
namespace Mlt;

/** Additive, repeatable local upgrades. Never replaces existing content. */
final class Schema
{
    public static function migrate(): void
    {
        $db = Database::connection();
        $db->beginTransaction();
        try {
            $db->exec(
                "CREATE TABLE IF NOT EXISTS videos(id INTEGER PRIMARY KEY,filename TEXT NOT NULL UNIQUE,title TEXT NOT NULL,poster_id INTEGER REFERENCES media(id),original_name TEXT NOT NULL,created_at TEXT NOT NULL)",
            );
            $columns = array_column(Database::all("PRAGMA table_info(machines)"), "name");
            if (!in_array("home_order", $columns, true)) {
                $db->exec("ALTER TABLE machines ADD COLUMN home_order INTEGER NOT NULL DEFAULT 0");
                $db->exec("UPDATE machines SET home_order=sort_order");
            }
            if (!in_array("video_id", $columns, true)) {
                $db->exec("ALTER TABLE machines ADD COLUMN video_id INTEGER REFERENCES videos(id)");
            }
            foreach (
                [
                    "home_product_limit" => "3",
                    "hero_media_id" => "0",
                    "hero_image_alt" => "Lebensmitteltechnik aus Edelstahl",
                    "home_video_id" => "0",
                    "show_home_video" => "0",
                    "home_settings_version" => "1",
                ]
                as $key => $value
            ) {
                Database::execute("INSERT OR IGNORE INTO settings(key,value) VALUES (?,?)", [$key, $value]);
            }
            $inquiryColumns = array_column(Database::all("PRAGMA table_info(inquiries)"), "name");
            foreach (["notification_state" => "TEXT NOT NULL DEFAULT 'inbox'", "notification_attempts" => "INTEGER NOT NULL DEFAULT 0"] as $column => $type) {
                if (!in_array($column, $inquiryColumns, true)) $db->exec("ALTER TABLE inquiries ADD COLUMN " . $column . " " . $type);
            }
            $db->exec("PRAGMA user_version=3");
            $db->commit();
        } catch (\Throwable $error) {
            $db->rollBack();
            throw $error;
        }
        if (!is_dir(Config::storage() . "/videos")) {
            mkdir(Config::storage() . "/videos", 0700, true);
        }
    }
}
