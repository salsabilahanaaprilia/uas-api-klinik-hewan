<?php
require __DIR__ . '/api/db.php';
$ch = curl_init(env('OMNI_URL'));
curl_setopt_array($ch, [
  CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20,
  CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . env('OMNI_KEY')],
  CURLOPT_POSTFIELDS => json_encode(['model' => env('OMNI_MODEL'), 'messages' => [['role' => 'user', 'content' => 'halo']], 'max_tokens' => 20]),
]);
$r = curl_exec($ch);
echo 'Model: ', env('OMNI_MODEL'), PHP_EOL, 'HTTP ', curl_getinfo($ch, CURLINFO_HTTP_CODE), PHP_EOL, curl_error($ch), PHP_EOL, substr((string)$r, 0, 300), PHP_EOL;
