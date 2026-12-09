<?php
declare(strict_types=1);

// Run from the command line after setting DB_HOST, DB_NAME, DB_USER and DB_PASSWORD.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
require_once __DIR__ . '/../config/database.php';

$email = $argv[1] ?? 'admin@example.com';
if (!is_string($email) || strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "请输入有效的管理员邮箱。\n");
    exit(1);
}

try {
    $db = database();
    $check = $db->prepare('SELECT id FROM admins WHERE email = ? LIMIT 1');
    $check->execute([$email]);
    if ($check->fetch()) {
        fwrite(STDERR, "该管理员账号已存在，未修改现有密码。\n");
        exit(1);
    }
    $password = bin2hex(random_bytes(12));
    $hash = password_hash($password, PASSWORD_DEFAULT);
    if ($hash === false) {
        throw new RuntimeException('Could not hash the password.');
    }
    $insert = $db->prepare('INSERT INTO admins (email, password_hash) VALUES (?, ?)');
    $insert->execute([$email, $hash]);
    echo "管理员账号创建成功。请妥善保存密码，关闭窗口后不会再次显示。\n";
    echo "邮箱：{$email}\n密码：{$password}\n";
} catch (Throwable $exception) {
    fwrite(STDERR, "创建失败，请检查数据库连接、admins 表和账号是否已存在。\n");
    exit(1);
}
