<?php

declare(strict_types=1);
require dirname(__DIR__) . "/app/bootstrap.php";
use Mlt\{Config, Database, Repository, Security};

$temp = sys_get_temp_dir() . "/mlt-tests-" . bin2hex(random_bytes(6));
mkdir($temp, 0700, true);
Config::load(["storage_path" => $temp, "app_key" => bin2hex(random_bytes(32))]);
Database::connection()->exec(file_get_contents(ROOT_PATH . "/database/schema.sql"));
$tests = 0;
function expect(bool $condition, string $message): void
{
    global $tests;
    $tests++;
    if (!$condition) {
        throw new RuntimeException("FAIL: " . $message);
    }
    echo "PASS " . $message . "\n";
}
try {
    expect(Security::safePath("stephan-um-80e"), "Normal slug accepted");
    foreach (
        ["../admin", "<script>", "x/y", "hello--world", "/absolute", "A-B", str_repeat("a", 121)]
        as $slug
    ) {
        expect(!Security::safePath($slug), "Invalid slug rejected: " . substr($slug, 0, 30));
    }
    expect(e('<img onerror="bad">') === "&lt;img onerror=&quot;bad&quot;&gt;", "HTML output escaped");
    expect(!str_contains(blocks("<script>alert(1)</script>"), "<script>"), "Page bodies cannot execute HTML");
    expect(Security::throttle("unit:login", 2, 900), "Rate attempt 1 accepted");
    expect(Security::throttle("unit:login", 2, 900), "Rate attempt 2 accepted");
    expect(!Security::throttle("unit:login", 2, 900), "Rate attempt 3 rejected");
    Database::execute("INSERT INTO settings(key,value) VALUES (?,?)", ["company", "' OR 1=1 --"]);
    expect(
        Repository::settings()["company"] === "' OR 1=1 --",
        "Prepared query handles SQL-like input as data",
    );
    $pw = bin2hex(random_bytes(12));
    $hash = password_hash($pw, PASSWORD_DEFAULT);
    expect(password_verify($pw, $hash), "Password hashing and verification");
    expect(!password_verify("wrong", $hash), "Wrong password rejected");
    Database::execute(
        "INSERT INTO machines(slug,title,status,created_at,updated_at) VALUES ('draft','Draft','draft',?,?)",
        [date("c"), date("c")],
    );
    expect(count(Repository::machines()) === 0, "Drafts absent from public catalog");
    expect(count(Repository::machines(false)) === 1, "Drafts visible to editorial repository");
    $id = Database::id();
    $n = Database::execute("UPDATE machines SET title=?,version=version+1 WHERE id=? AND version=?", [
        "New",
        $id,
        1,
    ]);
    expect($n === 1, "Matching version can be saved");
    $n = Database::execute("UPDATE machines SET title=? WHERE id=? AND version=?", ["Stale", $id, 1]);
    expect($n === 0, "Stale version cannot overwrite changes");
    expect(Database::one("PRAGMA integrity_check")["integrity_check"] === "ok", "Database integrity");
    echo "Completed $tests meaningful checks.\n";
} finally {
    // Test database is a uniquely named disposable fixture, never application data.
    foreach (glob($temp . "/*") ?: [] as $file) {
        if (is_file($file)) {
            @unlink($file);
        }
    }
    @rmdir($temp);
}
