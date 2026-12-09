<?php

declare(strict_types=1);

namespace Mlt\Services;

use Mlt\{Config, Database, HttpException, Security};

final class MediaService
{
    public function upload(array $file, string $alt): int
    {
        if (($file["error"] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new HttpException(422, "Не удалось загрузить файл. Максимум 8 МБ.");
        }
        if (!is_uploaded_file($file["tmp_name"]) || $file["size"] > 8 * 1024 * 1024) {
            throw new HttpException(422, "Допустимы изображения до 8 МБ.");
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file["tmp_name"]);
        if (!in_array($mime, ["image/jpeg", "image/png", "image/webp"], true)) {
            throw new HttpException(422, "Разрешены только JPEG, PNG и WebP.");
        }
        $size = @getimagesize($file["tmp_name"]);
        if (!$size || $size[0] * $size[1] > 20000000) {
            throw new HttpException(422, "Размер изображения не должен превышать 20 мегапикселей.");
        }
        $bytes = file_get_contents($file["tmp_name"]);
        $image = @imagecreatefromstring($bytes);
        if (!$image) {
            throw new HttpException(422, "Изображение повреждено.");
        }
        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, 1800 / max($width, $height));
        $target = imagecreatetruecolor((int) round($width * $scale), (int) round($height * $scale));
        imagefill($target, 0, 0, imagecolorallocate($target, 245, 248, 249));
        imagecopyresampled($target, $image, 0, 0, 0, 0, imagesx($target), imagesy($target), $width, $height);
        $name = bin2hex(random_bytes(16)) . ".webp";
        $path = Config::storage() . "/media/" . $name;
        if (!imagewebp($target, $path, 85)) {
            throw new HttpException(500, "Не удалось сохранить изображение.");
        }
        try {
            Database::execute(
                "INSERT INTO media(filename,original_name,alt,width,height,bytes,created_at) VALUES (?,?,?,?,?,?,?)",
                [
                    $name,
                    mb_substr(basename($file["name"]), 0, 200),
                    mb_substr($alt, 0, 300),
                    imagesx($target),
                    imagesy($target),
                    filesize($path),
                    date("c"),
                ],
            );
        } catch (\Throwable $e) {
            unlink($path);
            throw $e;
        } finally {
            imagedestroy($image);
            imagedestroy($target);
        }
        $id = Database::id();
        Security::audit("media.upload", (string) $id);
        return $id;
    }
}
