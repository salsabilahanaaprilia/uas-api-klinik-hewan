<?php
require_once __DIR__ . '/db.php';

const URGENSI_VALID = ['rendah', 'sedang', 'darurat'];

/**
 * Meringkas keluhan dan mengusulkan urgensi lewat OmniRoute.
 * Mengembalikan ['ringkasan' => ..., 'urgensi' => ...] atau null jika gagal.
 * API key hanya dibaca di server (.env), tidak pernah dikirim ke browser.
 */
function ringkas_keluhan(string $keluhan): ?array {
    $key = env('OMNI_KEY');
    if ($key === '' || strpos($key, 'ISI_DENGAN') === 0) return null;

    $sistem = 'Kamu asisten pendaftaran klinik hewan. Tugasmu HANYA: (1) meringkas keluhan pemilik hewan menjadi 1-2 kalimat bahasa Indonesia, '
        . '(2) mengusulkan tingkat urgensi: "rendah", "sedang", atau "darurat". '
        . 'DILARANG memberi diagnosis dan DILARANG menyebut nama obat atau dosis. '
        . 'Balas HANYA JSON valid tanpa teks lain, format: {"ringkasan":"...","urgensi":"rendah|sedang|darurat"}';

    $payload = json_encode([
        'model' => env('OMNI_MODEL'),
        'temperature' => 0.2,
        'messages' => [
            ['role' => 'system', 'content' => $sistem],
            ['role' => 'user', 'content' => $keluhan],
        ],
    ], JSON_UNESCAPED_UNICODE);

    $ch = curl_init(env('OMNI_URL', 'https://omni.ib-center.com/v1/chat/completions'));
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . $key],
    ]);
    $resp = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($resp === false || $code !== 200) return null;

    $isi = json_decode($resp, true)['choices'][0]['message']['content'] ?? '';
    $isi = trim(preg_replace('/^```(?:json)?|```$/m', '', $isi));
    $hasil = json_decode($isi, true);
    if (!is_array($hasil)) return null;

    $urgensi = strtolower(trim((string)($hasil['urgensi'] ?? '')));
    $ringkasan = trim((string)($hasil['ringkasan'] ?? ''));
    if (!in_array($urgensi, URGENSI_VALID, true) || $ringkasan === '') return null;

    return ['ringkasan' => mb_substr($ringkasan, 0, 300), 'urgensi' => $urgensi];
}
