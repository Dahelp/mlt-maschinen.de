<?php
declare(strict_types=1);
namespace Mlt\Services;
use Mlt\{Config, Database, HttpException};

/** Serve imported MP4 files with byte ranges for native playback and seeking. */
final class VideoService
{
    public function stream(int $id): void
    {
        $video = Database::one("SELECT * FROM videos WHERE id=?", [$id]);
        if (!$video || !preg_match('/^[a-f0-9]{32}\.mp4$/D', $video["filename"])) {
            throw new HttpException(404, "Video nicht gefunden.");
        }
        $path = Config::storage() . "/videos/" . $video["filename"];
        if (!is_file($path)) {
            throw new HttpException(404, "Video nicht gefunden.");
        }
        $size = filesize($path);
        $start = 0;
        $end = $size - 1;
        header("Content-Type: video/mp4");
        header("Accept-Ranges: bytes");
        header("Cache-Control: public, max-age=86400");
        $range = $_SERVER["HTTP_RANGE"] ?? "";
        if ($range !== "") {
            $valid = (bool) preg_match('/^bytes=(\d*)-(\d*)$/D', $range, $match);
            if ($valid && ($match[1] !== "" || $match[2] !== "")) {
                if ($match[1] === "") {
                    $length = (int) $match[2];
                    $valid = $length > 0;
                    $start = max(0, $size - $length);
                } else {
                    $start = (int) $match[1];
                    $end = $match[2] === "" ? $size - 1 : min($size - 1, (int) $match[2]);
                }
                $valid = $valid && $start < $size && $start <= $end;
            } else {
                $valid = false;
            }
            if (!$valid) {
                http_response_code(416);
                header("Content-Range: bytes */" . $size);
                header("Content-Length: 0");
                return;
            }
            http_response_code(206);
            header("Content-Range: bytes " . $start . "-" . $end . "/" . $size);
        }
        $remaining = $end - $start + 1;
        header("Content-Length: " . $remaining);
        if ($_SERVER["REQUEST_METHOD"] === "HEAD") {
            return;
        }
        session_write_close();
        $handle = fopen($path, "rb");
        if ($handle === false) {
            throw new HttpException(500, "Video ist vorübergehend nicht verfügbar.");
        }
        try {
            fseek($handle, $start);
            while ($remaining > 0 && !feof($handle) && !connection_aborted()) {
                $chunk = fread($handle, min(65536, $remaining));
                if ($chunk === false || $chunk === "") {
                    break;
                }
                echo $chunk;
                $remaining -= strlen($chunk);
            }
        } finally {
            fclose($handle);
        }
    }
}
