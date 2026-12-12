<?php

declare(strict_types=1);

// Deliberate, one-time content update; never runs during ordinary deployments.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
umask(0077);
require dirname(__DIR__, 2) . '/app/bootstrap.php';

use Mlt\{Config, Database, Repository};

if (!in_array('--apply', $argv ?? [], true)) {
    fwrite(STDERR, "Usage: php database/updates/catalogue-2026-12-12.php --apply\nCreates a private SQLite backup and applies the approved catalogue once.\n");
    exit(2);
}
$payload = json_decode(file_get_contents(ROOT_PATH . '/seed/catalogue-2026-12-12.json'), true, 512, JSON_THROW_ON_ERROR);
$marker = 'catalogue_update_20261212';
$private = Config::local() ? ROOT_PATH . '/.local' : dirname(Config::storage());
if (!is_dir($private . '/backups') && !mkdir($private . '/backups', 0700, true)) {
    throw new RuntimeException('Cannot create private backup directory');
}
$lock = fopen($private . '/deploy.lock', 'c');
if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
    throw new RuntimeException('A deployment or content update is running');
}
$db = Database::connection();
try {
    if (Database::one('SELECT value FROM settings WHERE key=?', [$marker])) {
        echo "Catalogue update already applied; subsequent CMS edits preserved.\n";
        exit;
    }
    if (Database::one('PRAGMA integrity_check')['integrity_check'] !== 'ok') {
        throw new RuntimeException('Database integrity failed');
    }
    // Refuse to overwrite products changed since this update was reviewed.
    foreach ($payload['expected_versions'] as $slug => $version) {
        $row = Database::one('SELECT version,status FROM machines WHERE slug=?', [$slug]);
        if (!$row || (int)$row['version'] !== $version || $row['status'] !== 'published') {
            throw new RuntimeException('Product changed since review: ' . $slug);
        }
    }
    foreach ($payload['machines'] as $machine) {
        if (Database::one('SELECT id FROM machines WHERE slug=?', [$machine['slug']])) {
            throw new RuntimeException('Product already exists: ' . $machine['slug']);
        }
    }
    $backup = $private . '/backups/catalogue-2026-12-12-' . gmdate('His') . '-' . bin2hex(random_bytes(3)) . '.sqlite';
    $db->exec('VACUUM INTO ' . $db->quote($backup));
    chmod($backup, 0600);
    $db->beginTransaction();
    $now = date('c');
    foreach ($payload['archive'] as $slug) {
        $row = Database::one('SELECT * FROM machines WHERE slug=?', [$slug]);
        Repository::revision('machine', (int)$row['id'], $row);
        if (Database::execute("UPDATE machines SET status='archived',featured=0,updated_at=?,version=version+1 WHERE id=? AND version=?", [$now,$row['id'],$payload['expected_versions'][$slug]]) !== 1) {
            throw new RuntimeException('Concurrent product edit');
        }
    }
    $keep = Database::one('SELECT * FROM machines WHERE slug=?', [$payload['retain']]);
    Repository::revision('machine', (int)$keep['id'], $keep);
    if (Database::execute('UPDATE machines SET featured=1,sort_order=30,home_order=30,updated_at=?,version=version+1 WHERE id=? AND version=?', [$now,$keep['id'],$payload['expected_versions'][$payload['retain']]]) !== 1) {
        throw new RuntimeException('Concurrent product edit');
    }
    $ids = [];
    foreach ($payload['machines'] as $machine) {
        $meta = $machine['image'];
        if (!preg_match('/^[a-f0-9]{32}\.webp$/D', $meta['filename'])) {
            throw new RuntimeException('Invalid image filename');
        }
        $source = ROOT_PATH . '/seed/media/' . $meta['filename'];
        $target = Config::storage() . '/media/' . $meta['filename'];
        if (!is_file($source) || hash_file('sha256', $source) !== $meta['sha256']) {
            throw new RuntimeException('Image checksum mismatch');
        }
        if (is_file($target) && hash_file('sha256', $target) !== $meta['sha256']) {
            throw new RuntimeException('Existing media differs');
        }
        if (!is_file($target) && !copy($source, $target)) {
            throw new RuntimeException('Cannot copy media');
        }
        chmod($target, 0600);
        $media = Database::one('SELECT id FROM media WHERE filename=?', [$meta['filename']]);
        if (!$media) {
            Database::execute('INSERT INTO media(filename,original_name,alt,width,height,bytes,created_at) VALUES (?,?,?,?,?,?,?)', [$meta['filename'],$meta['original_name'],$meta['alt'],$meta['width'],$meta['height'],filesize($source),$now]);
            $media = ['id'=>Database::id()];
        }
        $data = [
            'slug'=>$machine['slug'], 'title'=>$machine['title'], 'manufacturer'=>'',
            'model'=>$machine['model'], 'reference'=>$machine['reference'],
            'category'=>'Schleiftechnik', 'year'=>'', 'availability'=>'available',
            'condition_text'=>'Ausführung auf Anfrage', 'excerpt'=>$machine['excerpt'],
            'description'=>$machine['description'],
            'specs_json'=>json_encode($machine['specs'], JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),
            'gallery_json'=>json_encode([(int)$media['id']], JSON_THROW_ON_ERROR),
            'cover_id'=>(int)$media['id'], 'status'=>'published', 'featured'=>1,
            'sort_order'=>$machine['order'], 'home_order'=>$machine['order'],
            'seo_title'=>$machine['seo_title'], 'seo_description'=>$machine['excerpt'],
            'created_at'=>$now, 'updated_at'=>$now,
        ];
        Database::execute('INSERT INTO machines (' . implode(',',array_keys($data)) . ') VALUES (' . implode(',',array_fill(0,count($data),'?')) . ')', array_values($data));
        $ids[$machine['slug']] = Database::id();
        Repository::revision('machine', Database::id(), $data);
    }
    $previous = [];
    foreach ($payload['settings'] as $key=>$value) {
        $previous[$key] = Database::one('SELECT value FROM settings WHERE key=?', [$key])['value'] ?? '';
        Database::execute('INSERT INTO settings(key,value) VALUES (?,?) ON CONFLICT(key) DO UPDATE SET value=excluded.value', [$key,$value]);
    }
    $previous['home_settings_version'] = Database::one('SELECT value FROM settings WHERE key=?', ['home_settings_version'])['value'] ?? '0';
    Repository::revision('settings', 0, $previous);
    Database::execute('UPDATE settings SET value=? WHERE key=?', [(string)((int)$previous['home_settings_version']+1),'home_settings_version']);
    Database::execute('INSERT INTO settings(key,value) VALUES (?,?)', [$marker,$now]);
    if (Database::all('PRAGMA foreign_key_check')) {
        throw new RuntimeException('Foreign key check failed');
    }
    $db->commit();
    echo json_encode(['status'=>'applied','backup'=>$backup,'new_ids'=>$ids,'published'=>Database::all("SELECT slug,title FROM machines WHERE status='published' ORDER BY sort_order,id")], JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES), "\n";
} catch (Throwable $e) {
    if ($db->inTransaction()) $db->rollBack();
    fwrite(STDERR, 'Catalogue update failed: ' . $e->getMessage() . "\n");
    throw $e;
} finally {
    flock($lock, LOCK_UN);
    fclose($lock);
}
