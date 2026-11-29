# Plan: Peminjaman Alat

Acuan: `PRD.md`, `erd.md`, `openapi.yaml`. Satu langkah = satu commit, dengan pesan commit persis seperti judulnya.
Perintah tes dijalankan di folder `backend/`. Di setiap akhir langkah selain langkah 3, `php artisan test` harus hijau.

## Langkah 1: `feat(loan): tambah tabel loans dan tolak hapus alat yang punya riwayat`
Migrasi, model `Loan`, factory, dan penolakan hapus alat.
**Selesai jika** `php artisan test --filter=LoanSchemaTest` hijau: database menolak dua pinjaman aktif kembar,
menerima pinjaman ulang setelah dikembalikan, dan `DELETE` alat yang punya riwayat menghasilkan 409 (AC6).

## Langkah 2: `feat(loan): endpoint catat dan daftar pinjaman`
`GET` dan `POST /api/loans` dengan validasi input, stok, kondisi, dan pinjaman dobel. Batas 3 pinjaman **belum** ada.
**Selesai jika** `php artisan test --filter=LoanApiTest` hijau: 201, 401, 422 input kosong, AC2, AC3, AC4.

## Langkah 3: `test(loan): pinjaman aktif ke-4 per NIM ditolak 422`
Hanya menambah `tests/Feature/LoanLimitTest.php`.
**Selesai jika** `php artisan test --filter=LoanLimitTest` **merah** karena server menjawab 201, bukan 422.
Gagal jika tes sudah hijau, atau merah karena sebab lain.

## Langkah 4: `feat(loan): batasi 3 pinjaman aktif per NIM`
Aturan AC1 di kode. Berkas `LoanLimitTest.php` tidak boleh diubah.
**Selesai jika** `php artisan test --filter=LoanLimitTest` hijau dan `git show --stat` commit ini
tidak memuat berkas tes tersebut.

## Langkah 5: `feat(loan): endpoint pengembalian alat`
`PATCH /api/loans/{loan}/return`.
**Selesai jika** `php artisan test --filter=LoanReturnTest` hijau: 200, 409 pada pengembalian kedua, 404, 401,
serta stok dan kuota pulih (AC5).

## Langkah 6: `feat(frontend): halaman peminjaman alat`
Halaman `/loans` berisi form pinjam, daftar pinjaman, tombol Kembalikan, dan pesan error dari server.
**Selesai jika** `npm run build` di `frontend/` berhasil, dan lewat `docker compose up -d --build` petugas bisa
meminjam, melihat penolakan pinjaman ke-4, dan mengembalikan alat dari browser.

## Revisi setelah rencana selesai
Enam langkah di atas digabung lewat PR #9. Setelah itu satu keputusan ditinjau ulang: PRD semula menaruh
permintaan bersamaan untuk NIM yang sama di luar cakupan. Keputusan itu ditolak karena membuat AC1 bisa dilanggar.
Perbaikannya masuk lewat branch `fix/loan-limit-race`, tes lebih dulu:
1. `test(loan): pinjaman NIM yang sama harus bergiliran saat bersamaan` (merah: 201, bukan 409)
2. `fix(loan): kunci per NIM agar batas pinjaman berlaku saat permintaan bersamaan` (hijau, beserta pembaruan dokumen)
