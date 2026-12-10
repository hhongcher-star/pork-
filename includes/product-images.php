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

/** Credentials are read on the server, never exposed to the browser. */
function cloudinary_settings(): ?array {
    $private = sfm_private_config();
    $cloudConfig = [];
    $root = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    if ($root !== false) {
        $file = dirname($root) . DIRECTORY_SEPARATOR . 'southern-fresh-cloudinary.php';
        if (is_file($file)) {
            $resolved = realpath($file);
            $normalize = static fn(string $p): string => rtrim(str_replace('\\', '/', PHP_OS_FAMILY === 'Windows' ? strtolower($p) : $p), '/');
            if ($resolved === false || $normalize($resolved) === $normalize($root) || str_starts_with($normalize($resolved), $normalize($root) . '/')) { throw new DomainException('云端照片设置必须放在网站目录之外。'); }
            $cloudConfig = require $resolved;
            if (!is_array($cloudConfig)) { throw new DomainException('云端照片设置有误，请检查 Cloudinary 配置。'); }
        }
    }
    $settings = [];
    foreach (['CLOUDINARY_CLOUD_NAME', 'CLOUDINARY_API_KEY', 'CLOUDINARY_API_SECRET'] as $key) {
        $env = getenv($key);
        $settings[$key] = $env !== false && $env !== '' ? $env : ($cloudConfig[$key] ?? $private[$key] ?? '');
        if (!is_string($settings[$key])) { throw new DomainException('云端照片设置有误，请检查 Cloudinary 配置。'); }
    }
    if ($settings['CLOUDINARY_CLOUD_NAME'] === '' && $settings['CLOUDINARY_API_KEY'] === '' && $settings['CLOUDINARY_API_SECRET'] === '') { return null; }
    if (!preg_match('/^[A-Za-z0-9_-]{1,63}$/D', $settings['CLOUDINARY_CLOUD_NAME']) || $settings['CLOUDINARY_API_KEY'] === '' || $settings['CLOUDINARY_API_SECRET'] === '') {
        throw new DomainException('请完整填写 Cloudinary 云端照片设置。');
    }
    return $settings;
}

/** Signed API calls are limited to a newly generated, application-owned ID. */
function cloudinary_image_request(array $settings, string $action, string $publicId, ?array $file = null): array {
    if (!function_exists('curl_init') || !class_exists('CURLFile')) { throw new DomainException('服务器尚未启用 PHP cURL，无法上传云端照片。'); }
    $timestamp = (string)time();
    $payload = [
        'public_id' => $publicId,
        'timestamp' => $timestamp,
        'api_key' => $settings['CLOUDINARY_API_KEY'],
        'signature' => sha1('public_id=' . $publicId . '&timestamp=' . $timestamp . $settings['CLOUDINARY_API_SECRET']),
    ];
    if ($file !== null) { $payload['file'] = new CURLFile($file['tmp_name'], $file['mime'], 'product.' . $file['extension']); }
    $handle = curl_init('https://api.cloudinary.com/v1_1/' . rawurlencode($settings['CLOUDINARY_CLOUD_NAME']) . '/image/' . $action);
    curl_setopt_array($handle, [CURLOPT_POST=>true, CURLOPT_POSTFIELDS=>$payload, CURLOPT_RETURNTRANSFER=>true, CURLOPT_CONNECTTIMEOUT=>10, CURLOPT_TIMEOUT=>40, CURLOPT_FOLLOWLOCATION=>false]);
    $body = curl_exec($handle);
    $status = (int)curl_getinfo($handle, CURLINFO_HTTP_CODE);
    curl_close($handle);
    $response = is_string($body) ? json_decode($body, true) : null;
    if ($status < 200 || $status >= 300 || !is_array($response)) { throw new DomainException('云端照片上传失败，请检查 Cloudinary 配置或稍后重试。'); }
    return $response;
}

/** Save validated images in Cloudinary on hosting, or locally for preview. */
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
    $cloudinary = cloudinary_settings();
    if ($cloudinary !== null) {
        $id = bin2hex(random_bytes(16));
        $publicId = 'southern-fresh-meat/' . $id;
        $response = cloudinary_image_request($cloudinary, 'upload', $publicId, ['tmp_name'=>$file['tmp_name'], 'mime'=>$mime, 'extension'=>$types[$mime]]);
        $format = $response['format'] ?? '';
        if (($response['public_id'] ?? '') !== $publicId || !in_array($format, ['jpg', 'png', 'webp'], true)) {
            try { cloudinary_image_request($cloudinary, 'destroy', $publicId); } catch (Throwable $ignored) { error_log('Cloudinary image cleanup failed.'); }
            throw new DomainException('云端照片返回格式有误，请重试。');
        }
        return 'cloudinary:' . $cloudinary['CLOUDINARY_CLOUD_NAME'] . ':' . $id . '.' . $format;
    }
    if (PHP_SAPI !== 'cli-server') { throw new DomainException('请先设置 Cloudinary，才能保存商品照片。'); }
    $filename = bin2hex(random_bytes(16)) . '.' . $types[$mime];
    $path = product_upload_directory(true) . DIRECTORY_SEPARATOR . $filename;
    if (!move_uploaded_file($file['tmp_name'], $path)) { throw new RuntimeException('图片保存失败，请稍后重试。'); }
    return 'upload:' . $filename;
}

/** Clean up only an image from an unsuccessful product save. */
function discard_new_product_image(string $image): void {
    if (preg_match('/^upload:([a-f0-9]{32}\.(?:jpg|png|webp))$/D', $image, $match)) {
        @unlink(product_upload_directory() . DIRECTORY_SEPARATOR . $match[1]);
    } elseif (preg_match('/^cloudinary:([A-Za-z0-9_-]{1,63}):([a-f0-9]{32})\.(?:jpg|png|webp)$/D', $image, $match)) {
        $settings = cloudinary_settings();
        if ($settings !== null && $settings['CLOUDINARY_CLOUD_NAME'] === $match[1]) {
            cloudinary_image_request($settings, 'destroy', 'southern-fresh-meat/' . $match[2]);
        }
    }
}
