<?php
// Buat akun petugas: php database/seed.php namauser katasandi
require __DIR__ . '/../api/db.php';
if ($argc < 3) { exit("Pakai: php database/seed.php username password\n"); }
$st = db()->prepare('INSERT INTO petugas (username, password_hash) VALUES (?, ?)');
$st->execute([$argv[1], password_hash($argv[2], PASSWORD_DEFAULT)]);
echo "Petugas dibuat: {$argv[1]}\n";
