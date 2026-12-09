<?php

declare(strict_types=1);
if (PHP_SAPI !== "cli") {
    exit(1);
}
require __DIR__ . "/app/bootstrap.php";
use Mlt\{Config, Database};

$command = $argv[1] ?? "help";
try {
    if ($command === "install") {
        foreach (["media", "videos", "sessions", "backups"] as $dir) {
            if (!is_dir(Config::storage() . "/" . $dir)) {
                mkdir(Config::storage() . "/" . $dir, 0700, true);
            }
        }
        if (is_file(Config::storage() . "/catalog.sqlite")) {
            throw new RuntimeException("Database already exists. Installation stopped without changes.");
        }
        if (!is_file(__DIR__ . "/.env.php")) {
            $config = require __DIR__ . "/config.example.php";
            $config["app_key"] = bin2hex(random_bytes(32));
            file_put_contents(
                __DIR__ . "/.env.php",
                "<?php\ndeclare(strict_types=1);\nreturn " . var_export($config, true) . ";\n",
            );
            Config::load($config);
        }
        Database::connection()->exec(file_get_contents(__DIR__ . "/database/schema.sql"));
        $seed = json_decode(
            file_get_contents(__DIR__ . "/seed/content.json"),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );
        Database::connection()->beginTransaction();
        foreach ($seed["media"] as $m) {
            copy(__DIR__ . "/seed/media/" . $m["filename"], Config::storage() . "/media/" . $m["filename"]);
            Database::execute(
                "INSERT INTO media(id,filename,original_name,alt,width,height,bytes,created_at) VALUES (?,?,?,?,?,?,?,?)",
                [
                    $m["id"],
                    $m["filename"],
                    $m["original_name"],
                    $m["alt"],
                    $m["width"],
                    $m["height"],
                    $m["bytes"],
                    date("c"),
                ],
            );
        }
        foreach ($seed["machines"] as $m) {
            Database::execute(
                "INSERT INTO machines(id,slug,title,manufacturer,model,reference,category,year,availability,condition_text,excerpt,description,specs_json,gallery_json,cover_id,status,featured,sort_order,seo_title,seo_description,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
                [
                    $m["id"],
                    $m["slug"],
                    $m["title"],
                    $m["manufacturer"],
                    $m["model"],
                    $m["reference"],
                    $m["category"],
                    $m["year"],
                    $m["availability"],
                    $m["condition_text"],
                    $m["excerpt"],
                    $m["description"],
                    json_encode($m["specs"], JSON_UNESCAPED_UNICODE),
                    json_encode($m["gallery"]),
                    $m["cover_id"],
                    "published",
                    $m["featured"],
                    $m["sort_order"],
                    $m["title"],
                    $m["excerpt"],
                    date("c"),
                    date("c"),
                ],
            );
        }
        foreach ($seed["pages"] as $p) {
            Database::execute(
                "INSERT INTO pages(slug,title,subtitle,body,image_id,status,seo_title,seo_description,created_at,updated_at) VALUES (?,?,?,?,?,'published',?,?,?,?)",
                [
                    $p["slug"],
                    $p["title"],
                    $p["subtitle"],
                    $p["body"],
                    $p["image_id"],
                    $p["title"],
                    $p["subtitle"],
                    date("c"),
                    date("c"),
                ],
            );
        }
        foreach ($seed["machines"] as $machine) {
            Database::execute("UPDATE machines SET home_order=? WHERE id=?", [
                $machine["home_order"] ?? $machine["sort_order"],
                $machine["id"],
            ]);
        }
        foreach ($seed["videos"] ?? [] as $video) {
            copy(
                __DIR__ . "/seed/videos/" . $video["filename"],
                Config::storage() . "/videos/" . $video["filename"],
            );
            Database::execute(
                "INSERT INTO videos(id,filename,title,poster_id,original_name,created_at) VALUES (?,?,?,?,?,?)",
                [
                    $video["id"],
                    $video["filename"],
                    $video["title"],
                    $video["poster_id"],
                    $video["original_name"],
                    date("c"),
                ],
            );
            Database::execute("UPDATE machines SET video_id=? WHERE slug=?", [
                $video["id"],
                $video["machine_slug"],
            ]);
        }
        $seed["settings"]["accent_color"] = "#00a19b";
        foreach ($seed["settings"] as $k => $v) {
            Database::execute("INSERT INTO settings(key,value) VALUES (?,?)", [$k, $v]);
        }
        foreach (
            [
                "/de/" => "/",
                "/de/gebrauchtmaschinen" => "/maschinen",
                "/index.php/gebrauchtmaschinen" => "/maschinen",
                "/de/ankauf" => "/maschinenankauf",
                "/de/unternehmen" => "/unternehmen",
                "/de/kontakt" => "/kontakt",
                "/index.php/kontakt" => "/kontakt",
                "/de/impressum" => "/impressum",
                "/datenschutzerklaerung" => "/datenschutz",
                "/de/datenschutzerklaerung" => "/datenschutz",
            ]
            as $from => $to
        ) {
            Database::execute("INSERT INTO redirects(from_path,to_path) VALUES (?,?)", [$from, $to]);
        }
        $password = bin2hex(random_bytes(12));
        $email = "admin@mlt.local";
        Database::execute(
            "INSERT INTO users(name,email,password_hash,role,created_at) VALUES (?,?,?,'owner',?)",
            ["Владелец", $email, password_hash($password, PASSWORD_DEFAULT), date("c")],
        );
        Database::connection()->commit();
        Mlt\Schema::migrate();
        if (!is_dir(__DIR__ . "/.local")) {
            mkdir(__DIR__ . "/.local", 0700);
        }
        file_put_contents(
            __DIR__ . "/.local/access.txt",
            "MLT local CMS\nURL: " .
                Config::base() .
                "/admin\nLogin: " .
                $email .
                "\nPassword: " .
                $password .
                "\n\nLocal development credentials. Keep this file private. Not included in Git.\n",
        );
        echo "Installed: 6 machines, 5 pages, " .
            count($seed["media"]) .
            " images. Access details: .local/access.txt\n";
    } elseif ($command === "migrate") {
        Mlt\Schema::migrate();
        echo "Schema upgraded without replacing content.\n";
    } elseif ($command === "mail:retry") {
        $rows = Database::all("SELECT id FROM inquiries WHERE notification_state IN ('inbox','failed') AND notification_attempts<5 ORDER BY id LIMIT 50");
        $submitted = 0;
        foreach ($rows as $row) if ((new Mlt\Services\NotificationService())->deliver($row['id'])) $submitted++;
        echo "Notifications handed to mail transport: " . $submitted . "\n";
    } elseif ($command === "user:reset") {
        $email = $argv[2] ?? "";
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException(
                "Usage: php cli.php user:reset EMAIL; provide a new password on stdin.",
            );
        }
        $password = trim(stream_get_contents(STDIN));
        if (strlen($password) < 14 || strlen($password) > 72) {
            throw new RuntimeException("Password must be 14-72 bytes.");
        }
        if (
            Database::execute(
                "UPDATE users SET password_hash=?,session_version=session_version+1 WHERE email=?",
                [password_hash($password, PASSWORD_DEFAULT), $email],
            ) !== 1
        ) {
            throw new RuntimeException("User not found.");
        }
        echo "Password replaced. Existing sessions revoked.\n";
    } elseif ($command === "check") {
        echo "PHP " . PHP_VERSION . "\n";
        foreach (["pdo_sqlite", "gd", "fileinfo", "mbstring", "zip"] as $ext) {
            if (!extension_loaded($ext)) {
                throw new RuntimeException("Missing extension: " . $ext);
            }
        }
        echo "Database integrity: " . Database::one("PRAGMA integrity_check")["integrity_check"] . "\n";
        echo "Mode: " .
            Config::get("environment") .
            "; local-only: " .
            (Config::get("local_only") ? "yes" : "no") .
            "\n";
    } else {
        echo "Commands: install | migrate | check | user:reset EMAIL (password via stdin)\n";
    }
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
