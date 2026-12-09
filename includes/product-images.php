<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/private-config.php';

/** Product images must live outside the web document root. */
function product_upload_directory(bool $create = false): string {
    $dir = getenv('PRODUCT_UPLOAD_DIR');
    if ($dir === false || $dir === '') { $dir = sfm_private_config()['PRODUCT_UPLOAD_DIR'] ?? ''; }
    if ($dir === false || $dir === '') {
        if (PHP_SAPI !== 'cli-server') { throw new RuntimeException('请先配置商品图片存储目录。'); }
        $dir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'southern-fresh-meat-uploads';
    }
    $parent = realpath(dirname($dir));
    if ($parent === false || basename($dir) === '.' || basename($dir) === '..') { throw new RuntimeException('商品图片存储目录无效。'); }
    $path = $parent . DIRECTORY_SEPARATOR . basename($dir);
    if (file_exists($path)) {
        $path = realpath($path);
        if ($path === false || !is_dir($path)) { throw new RuntimeException('商品图片存储目录无效。'); }
    }
    $root = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    $normalize = static fn(string $p): string => rtrim(strtolower(str_replace('\\', '/', $p)), '/') . '/';
    if ($root !== false && str_starts_with($normalize($path), $normalize($root))) { throw new RuntimeException('商品图片存储目录必须位于网站根目录之外。'); }
    if ($create && !is_dir($path) && !mkdir($path, 0750, true) && !is_dir($path)) { throw new RuntimeException('无法创建商品图片目录。'); }
    return $path;
}

/** Save a validated image under a random, non-executable filename. */
function save_product_image(array $file): ?string {
    $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($error === UPLOAD_ERR_NO_FILE) { return null; }
    if ($error !== UPLOAD_ERR_OK || !is_string($file['tmp_name'] ?? null) || !is_uploaded_file($file['tmp_name'])) {
        throw new DomainException('图片上传失败，请选择不超过 2 MB 的图片。');
    }
    if (!is_int($file['size'] ?? null) || $file['size'] < 1 || $file['size'] > 2 * 1024 * 1024) {
        throw new DomainException('图片大小不能超过 2 MB。');
    }
    $info = @getimagesize($file['tmp_name']);
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $types = ['image/jpeg'=>'jpg', 'image/png'=>'png', 'image/webp'=>'webp'];
    if (!$info || !isset($types[$mime]) || ($info['mime'] ?? '') !== $mime || $info[0] < 1 || $info[1] < 1 || $info[0] > 10000 || $info[1] > 10000 || $info[0] * $info[1] > 20000000) {
        throw new DomainException('请选择有效的 JPG、PNG 或 WebP 图片。');
    }
    $filename = bin2hex(random_bytes(16)) . '.' . $types[$mime];
    $path = product_upload_directory(true) . DIRECTORY_SEPARATOR . $filename;
    if (!move_uploaded_file($file['tmp_name'], $path)) { throw new RuntimeException('图片保存失败，请稍后重试。'); }
    return $filename;
}
