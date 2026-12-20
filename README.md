# UAS API - Klinik Hewan

Aplikasi antrean klinik hewan (PHP + MySQL) dengan fitur AI ringkasan keluhan dan usulan urgensi (OmniRoute).

## Menjalankan
1. Impor `database/schema.sql` ke MySQL.
2. Salin `.env.example` menjadi `.env`, isi kredensial DB dan `OMNI_KEY`, `OMNI_MODEL` (jangan di-commit).
3. Buat akun petugas: `php database/seed.php namauser katasandi`
4. Jalankan: `php -S localhost:8000 -t public router.php` lalu buka http://localhost:8000

## Endpoint (semua kecuali login butuh sesi login)
| Metode | Alamat | Fungsi |
|---|---|---|
| POST | /api/login | Masuk petugas. Body: `{"username","password"}` |
| POST | /api/logout | Keluar |
| GET | /api/hewan?q=milo atau ?hp=0812 | Cari hewan berdasarkan nama atau HP pemilik |
| POST | /api/hewan | Tambah hewan. Body: `{"nama","jenis","umur_tahun","nama_pemilik","hp_pemilik"}` |
| GET | /api/hewan/{id}/kunjungan | Riwayat kunjungan (termasuk selesai/batal) |
| POST | /api/kunjungan | Daftar kunjungan + AI. Body: `{"hewan_id","keluhan","urgensi"?}` |
| GET | /api/antrean | Antrean aktif: darurat dulu, lainnya urut waktu datang |
| PATCH | /api/kunjungan/{id}/status | Ubah status: menunggu, diperiksa, selesai, batal. Body: `{"status"}` |
| PATCH | /api/kunjungan/{id}/urgensi | Ubah urgensi manual. Body: `{"urgensi"}` |

Tidak ada endpoint hapus kunjungan; kunjungan hanya dibatalkan.

Contoh `POST /api/kunjungan` berhasil (201):
`{"id":87,"ringkasan_ai":"...","urgensi":"sedang","ai_berhasil":true,"status":"menunggu"}`
Jika AI gagal (tetap 201): `{"id":88,"ringkasan_ai":null,"urgensi":"sedang","ai_berhasil":false,"pesan":"AI gagal. Pilih urgensi secara manual."}`

## Keamanan
API key hanya di `.env` (server, diabaikan git). Kata sandi di-hash (`password_hash`). Query memakai prepared statement. Output UI di-escape.
