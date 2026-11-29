# PRD: Peminjaman Alat Lab

## Masalah
Aplikasi Inventaris Alat Lab hanya mencatat jumlah alat yang **dimiliki** lab. Siapa yang sedang memegang alat
masih dicatat di kertas, sehingga petugas tidak tahu berapa unit yang benar-benar tersedia, satu mahasiswa
bisa menimbun banyak alat, dan alat rusak masih bisa keluar dari lab.

## Penggunanya siapa
Petugas lab yang sudah login. Petugas mencatat peminjaman dan pengembalian di meja lab.
Mahasiswa peminjam **tidak** punya akun; petugas mengetik NIM dan namanya.
Satu **pinjaman** = satu NIM + satu jenis alat + jumlah unit (minimal 1). Pinjaman **aktif** = belum dikembalikan.

## Out of scope
- Akun atau halaman untuk mahasiswa, dan daftar induk mahasiswa (NIM tidak dicek ke sistem kampus).
- Tanggal jatuh tempo, denda, dan notifikasi.
- Pengembalian sebagian, serta ubah atau hapus data pinjaman.
- Validasi saat jumlah alat diturunkan di bawah jumlah yang sedang dipinjam.

## Acceptance criteria
- **AC1 (batas per mahasiswa).** Satu NIM maksimal punya **3 pinjaman aktif**. Yang dihitung baris pinjaman,
  bukan jumlah unit: 1 pinjaman berisi 5 unit dihitung 1. Permintaan ke-4 ditolak **422** pada field
  `borrower_nim`, dan tidak ada data tersimpan. Batas ini berlaku juga bila permintaan datang **bersamaan**:
  permintaan untuk NIM yang sama diproses bergiliran, dan yang tidak mendapat giliran dalam 3 detik ditolak **409**.
- **AC2 (stok).** Stok tersedia = jumlah alat dikurangi total unit pada pinjaman aktif. Meminjam melebihi stok
  tersedia ditolak **422** pada field `quantity`. Meminjam tepat sebanyak stok tersedia diterima. Jumlah alat
  di data inventaris tidak berubah karena peminjaman.
- **AC3 (kondisi).** Alat berkondisi `rusak berat` tidak bisa dipinjam: **422** pada `equipment_id`.
  Alat `baik` dan `rusak ringan` boleh dipinjam.
- **AC4 (tidak dobel).** NIM yang masih meminjam alat X tidak bisa membuat pinjaman aktif kedua untuk alat X:
  **422** pada `equipment_id`. Setelah dikembalikan, ia boleh meminjam alat X lagi.
- **AC5 (pengembalian).** Mengembalikan pinjaman aktif menghasilkan **200** dan `returned_at` terisi; stok
  tersedia dan kuota AC1 langsung pulih. Mengembalikan pinjaman yang sama lagi ditolak **409** dan
  `returned_at` tidak berubah.
- **AC6 (riwayat aman).** Alat yang pernah dipinjam (aktif maupun sudah kembali) tidak bisa dihapus: **409**.

Semua endpoint peminjaman menolak permintaan tanpa token dengan **401**.
