<?php
// Temporary, read-only troubleshooting page. Remove after use.
error_reporting(0);
ini_set('display_errors', '0');
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');
echo "网站连接诊断\n";
echo 'PHP: ' . PHP_VERSION . "\n";
if (version_compare(PHP_VERSION, '8.0.0', '<')) {
    exit("结果: PHP 版本过低，需要 PHP 8.0 或以上。\n");
}
if (!extension_loaded('pdo_mysql')) {
    exit("结果: 服务器没有启用 PDO MySQL。\n");
}
if (!is_file(__DIR__ . '/config/database.php') || !is_file(__DIR__ . '/config/private-config.php')) {
    exit("结果: 网站数据库配置程序文件缺失。\n");
}
try {
    require __DIR__ . '/config/database.php';
    $db = database();
    $db->query("SELECT p.id, p.category_id, p.slug, p.name_zh, p.description, p.image_path, p.price_per_kg, p.active, c.slug FROM products p JOIN categories c ON c.id = p.category_id LIMIT 1");
    echo "结果: 数据库连接和商品读取正常；需要检查其他 PHP 错误。\n";
} catch (Throwable $e) {
    if ($e instanceof PDOException) {
        $info = $e->errorInfo;
        $number = is_array($info) && isset($info[1]) ? (int)$info[1] : 0;
        if ($number === 1045) {
            echo "结果: 数据库账号或密码不匹配。\n";
        } elseif ($number === 1049) {
            echo "结果: 数据库名称不正确。\n";
        } elseif (in_array($number, [2002, 2003], true)) {
            echo "结果: 无法连接数据库服务器。\n";
        } elseif ($number === 1146 || $number === 1054) {
            echo "结果: 数据表或字段与网站代码不匹配。\n";
        } else {
            echo "结果: 数据库错误（代码 " . $number . "）。\n";
        }
    } else {
        echo "结果: 网站数据库配置或程序出错（" . get_class($e) . "）。\n";
    }
}
