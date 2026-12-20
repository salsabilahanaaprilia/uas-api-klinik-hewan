<?php
// Jalankan: php -S localhost:8000 -t public router.php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (strpos($path, '/api/') === 0) {
    require __DIR__ . '/api/index.php';
    return true;
}
return false; // file statis di folder public
