# Daftar Kebutuhan - Klinik Hewan

## Data hewan dan pemilik
- Mencatat nama hewan, jenis hewan (kucing, anjing, dll.), dan umur.
- Mencatat nama pemilik dan nomor HP pemilik (untuk membedakan hewan dengan nama yang sama).

## Pencarian pasien lama
- Dapat mencari pasien lama berdasarkan nama hewan atau nomor HP pemilik.

## Riwayat kunjungan
- Menampilkan riwayat kunjungan berupa tanggal, keluhan, dan status penyelesaian (selesai atau tidak).
- Kunjungan yang dibatalkan tetap tersimpan di riwayat (tidak dihapus permanen).

## Alur pendaftaran, antrean, dan status
- Petugas mendaftarkan kunjungan dan mencatat keluhan pemilik.
- Antrean memprioritaskan status darurat di paling atas; selain darurat mengikuti urutan datang (sedang dan ringan tidak saling menyalip).
- Status kunjungan: menunggu, diperiksa, selesai, dan batal (diubah dari layar antrean).
- Kunjungan berstatus selesai atau batal tidak tampil pada antrean aktif.
- Tidak ada penghapusan data kunjungan; jika batal/salah input, ubah status menjadi batal.

## Kebutuhan AI
- Meringkas keluhan pemilik menjadi 1-2 kalimat.
- Mengusulkan tingkat urgensi: rendah, sedang, atau darurat.
- AI hanya mengusulkan; petugas atau dokter berhak mengubah tingkat urgensi.
- AI dilarang memberikan diagnosis dan menyebut nama obat.
- Jika AI gagal/tidak dapat diakses (misalnya internet mati), pendaftaran tetap berjalan dan petugas memilih urgensi secara manual.

## Akses pengguna dan batasan cakupan
- Aplikasi hanya dapat diakses oleh petugas klinik menggunakan nama pengguna dan kata sandi (bukan untuk pemilik hewan, dan tidak menggunakan kata sandi Wi-Fi "klinik 123").
- Pembayaran (QR, struk, laporan keuangan bulanan) tidak masuk ke aplikasi karena tetap memakai mesin kasir yang ada.
- Pengiriman pesan WhatsApp otomatis saat giliran tiba ditunda untuk tahap berikutnya.
