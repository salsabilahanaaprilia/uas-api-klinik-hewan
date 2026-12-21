<?php
declare(strict_types=1);
session_start();
header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/db.php';
require __DIR__ . '/ai.php';

function out($data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
function body(): array {
    $j = json_decode(file_get_contents('php://input'), true);
    return is_array($j) ? $j : [];
}
function butuh_login(): void {
    if (empty($_SESSION['petugas_id'])) out(['error' => 'Belum login'], 401);
}

$method = $_SERVER['REQUEST_METHOD'];
$seg = explode('/', trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/')); // api/resource/id/sub
$res = $seg[1] ?? '';
$id  = isset($seg[2]) && ctype_digit($seg[2]) ? (int)$seg[2] : null;
$sub = $seg[3] ?? null;

try {
    // ---------- LOGIN ----------
    if ($res === 'login' && $method === 'POST') {
        $b = body();
        $st = db()->prepare('SELECT id, password_hash FROM petugas WHERE username = ?');
        $st->execute([trim((string)($b['username'] ?? ''))]);
        $p = $st->fetch();
        if (!$p || !password_verify((string)($b['password'] ?? ''), $p['password_hash'])) {
            out(['error' => 'Username atau kata sandi salah'], 401);
        }
        session_regenerate_id(true);
        $_SESSION['petugas_id'] = $p['id'];
        out(['ok' => true]);
    }
    if ($res === 'logout' && $method === 'POST') { session_destroy(); out(['ok' => true]); }

    butuh_login();

    // ---------- HEWAN ----------
    if ($res === 'hewan' && $id === null && $method === 'GET') {
        $q = trim((string)($_GET['q'] ?? ''));
        $hp = trim((string)($_GET['hp'] ?? ''));
        if ($q === '' && $hp === '') out(['error' => 'Isi q (nama hewan) atau hp (nomor HP pemilik)'], 422);
        $sql = 'SELECT * FROM hewan WHERE 1=1'; $par = [];
        if ($q !== '')  { $sql .= ' AND nama LIKE ?';        $par[] = "%$q%"; }
        if ($hp !== '') { $sql .= ' AND hp_pemilik LIKE ?';  $par[] = "%$hp%"; }
        $st = db()->prepare($sql . ' ORDER BY nama LIMIT 50');
        $st->execute($par);
        out($st->fetchAll());
    }
    if ($res === 'hewan' && $id === null && $method === 'POST') {
        $b = body();
        $nama = trim((string)($b['nama'] ?? '')); $jenis = trim((string)($b['jenis'] ?? ''));
        $pem = trim((string)($b['nama_pemilik'] ?? '')); $hp = trim((string)($b['hp_pemilik'] ?? ''));
        $umur = ($b['umur_tahun'] ?? '') === '' ? null : $b['umur_tahun'];
        if ($nama === '' || $jenis === '' || $pem === '') out(['error' => 'Nama, jenis, dan nama pemilik wajib diisi'], 422);
        if (!preg_match('/^\+?[0-9]{8,15}$/', $hp)) out(['error' => 'Nomor HP harus 8-15 digit angka'], 422);
        if ($umur !== null && (!is_numeric($umur) || $umur < 0 || $umur > 50)) out(['error' => 'Umur harus angka 0-50'], 422);
        $st = db()->prepare('INSERT INTO hewan (nama, jenis, umur_tahun, nama_pemilik, hp_pemilik) VALUES (?,?,?,?,?)');
        $st->execute([$nama, $jenis, $umur, $pem, $hp]);
        out(['id' => (int)db()->lastInsertId()], 201);
    }
    if ($res === 'hewan' && $id !== null && $sub === 'kunjungan' && $method === 'GET') {
        $st = db()->prepare('SELECT id, waktu_datang, keluhan, ringkasan_ai, urgensi, status FROM kunjungan WHERE hewan_id = ? ORDER BY waktu_datang DESC, id DESC');
        $st->execute([$id]);
        out($st->fetchAll()); // termasuk yang batal/selesai
    }

    // ---------- KUNJUNGAN ----------
    if ($res === 'kunjungan' && $id === null && $method === 'POST') {
        $b = body();
        $hewanId = (int)($b['hewan_id'] ?? 0);
        $keluhan = trim((string)($b['keluhan'] ?? ''));
        $manual = $b['urgensi'] ?? null;
        if ($keluhan === '' || mb_strlen($keluhan) > 2000) out(['error' => 'Keluhan wajib diisi (maks 2000 karakter)'], 422);
        if ($manual !== null && $manual !== '' && !in_array($manual, URGENSI_VALID, true)) out(['error' => 'Urgensi tidak valid'], 422);
        $cek = db()->prepare('SELECT id FROM hewan WHERE id = ?'); $cek->execute([$hewanId]);
        if (!$cek->fetch()) out(['error' => 'Hewan tidak ditemukan'], 404);

        $pakaiAi = ($b['pakai_ai'] ?? true) !== false;
        $ai = $pakaiAi ? ringkas_keluhan($keluhan) : null; // null jika AI dimatikan atau gagal
        $pesan = null;
        if ($ai) {
            $urgensi = ($manual !== null && $manual !== '') ? $manual : $ai['urgensi'];
        } else {
            $urgensi = ($manual !== null && $manual !== '') ? $manual : 'sedang';
            $pesan = $pakaiAi ? 'AI gagal. Pilih urgensi secara manual.' : 'AI dimatikan. Pilih urgensi secara manual.';
        }
        $st = db()->prepare('INSERT INTO kunjungan (hewan_id, keluhan, ringkasan_ai, urgensi, urgensi_dari_ai) VALUES (?,?,?,?,?)');
        $st->execute([$hewanId, $keluhan, $ai['ringkasan'] ?? null, $urgensi, $ai['urgensi'] ?? null]);
        out([
            'id' => (int)db()->lastInsertId(),
            'ringkasan_ai' => $ai['ringkasan'] ?? null,
            'urgensi' => $urgensi,
            'ai_berhasil' => $ai !== null,
            'pesan' => $pesan,
            'status' => 'menunggu',
        ], 201);
    }
    if ($res === 'kunjungan' && $id !== null && $sub === 'status' && $method === 'PATCH') {
        $baru = (string)(body()['status'] ?? '');
        $boleh = ['menunggu' => ['diperiksa', 'batal'], 'diperiksa' => ['selesai', 'batal']];
        $st = db()->prepare('SELECT status FROM kunjungan WHERE id = ?'); $st->execute([$id]);
        $k = $st->fetch();
        if (!$k) out(['error' => 'Kunjungan tidak ditemukan'], 404);
        if (!in_array($baru, $boleh[$k['status']] ?? [], true)) out(['error' => "Status tidak bisa diubah dari {$k['status']} ke $baru"], 422);
        db()->prepare('UPDATE kunjungan SET status = ? WHERE id = ?')->execute([$baru, $id]);
        out(['id' => $id, 'status' => $baru]);
    }
    if ($res === 'kunjungan' && $id !== null && $sub === 'urgensi' && $method === 'PATCH') {
        $baru = (string)(body()['urgensi'] ?? '');
        if (!in_array($baru, URGENSI_VALID, true)) out(['error' => 'Urgensi tidak valid'], 422);
        $st = db()->prepare("UPDATE kunjungan SET urgensi = ? WHERE id = ? AND status IN ('menunggu','diperiksa')");
        $st->execute([$baru, $id]);
        if ($st->rowCount() === 0) out(['error' => 'Kunjungan tidak ditemukan atau sudah selesai/batal'], 404);
        out(['id' => $id, 'urgensi' => $baru]);
    }
    // Sengaja TIDAK ada DELETE /api/kunjungan: data kunjungan tidak boleh dihapus, hanya dibatalkan.

    // ---------- ANTREAN ----------
    if ($res === 'antrean' && $method === 'GET') {
        $sql = "SELECT k.id, k.waktu_datang, k.keluhan, k.ringkasan_ai, k.urgensi, k.status,
                       h.id AS hewan_id, h.nama AS hewan, h.jenis, h.nama_pemilik, h.hp_pemilik
                FROM kunjungan k JOIN hewan h ON h.id = k.hewan_id
                WHERE k.status IN ('menunggu','diperiksa')
                ORDER BY (k.urgensi = 'darurat') DESC, k.waktu_datang ASC, k.id ASC";
        out(db()->query($sql)->fetchAll());
    }

    // ---------- CHATBOT ASISTEN ----------
    if ($res === 'chat' && $method === 'POST') {
        $b = body();
        $pesan = trim((string)($b['pesan'] ?? ''));
        if ($pesan === '' || mb_strlen($pesan) > 500) out(['error' => 'Pertanyaan wajib diisi (maks 500 karakter)'], 422);
        $rows = db()->query("SELECT k.urgensi, k.status, k.waktu_datang, k.ringkasan_ai, k.keluhan, h.nama, h.jenis
                             FROM kunjungan k JOIN hewan h ON h.id = k.hewan_id
                             WHERE k.status IN ('menunggu','diperiksa')
                             ORDER BY (k.urgensi = 'darurat') DESC, k.waktu_datang ASC, k.id ASC")->fetchAll();
        $baris = [];
        foreach ($rows as $i => $r) {
            $baris[] = ($i + 1) . '. ' . $r['nama'] . ' (' . $r['jenis'] . '), urgensi ' . $r['urgensi'] . ', status ' . $r['status']
                . ', datang ' . substr($r['waktu_datang'], 11, 5) . ', keluhan: ' . mb_substr($r['ringkasan_ai'] ?: $r['keluhan'], 0, 120);
        }
        $data = $baris ? implode("\n", $baris) : '(antrean kosong)';
        $jawab = tanya_asisten($pesan, is_array($b['riwayat'] ?? null) ? $b['riwayat'] : [], $data);
        if ($jawab === null) out(['jawaban' => null, 'pesan' => 'Asisten AI sedang tidak bisa dipakai. Antrean tetap bisa dikelola manual.']);
        out(['jawaban' => $jawab]);
    }

    out(['error' => 'Endpoint tidak ditemukan'], 404);
} catch (Throwable $e) {
    error_log($e->getMessage());
    out(['error' => 'Terjadi kesalahan di server'], 500);
}
