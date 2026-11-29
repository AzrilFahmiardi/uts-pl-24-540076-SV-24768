# ERD: Peminjaman Alat

```mermaid
erDiagram
    users ||--o{ loans : "mencatat"
    equipment ||--o{ loans : "dipinjam"

    users {
        bigint id PK
        string name
        string email UK
        string password
    }
    equipment {
        bigint id PK
        string name
        string code UK
        string category
        enum condition "baik | rusak ringan | rusak berat"
        int quantity "jumlah yang dimiliki lab"
    }
    loans {
        bigint id PK
        bigint equipment_id FK "NOT NULL, restrict delete"
        bigint user_id FK "NOT NULL, petugas pencatat"
        string borrower_nim "NOT NULL, maks 30, ber-index"
        string borrower_name "NOT NULL"
        int quantity "NOT NULL, minimal 1"
        timestamp borrowed_at "NOT NULL"
        timestamp returned_at "NULL = masih dipinjam"
        tinyint active_marker "generated: 1 jika aktif, NULL jika kembali"
        timestamp created_at "NULL"
        timestamp updated_at "NULL"
    }
```

Tabel `users` dan `equipment` sudah ada; fitur ini hanya menambah tabel `loans`.
Peminjam bukan tabel tersendiri karena tidak punya akun dan tidak ada data induk mahasiswa.

## Aturan yang ditegakkan database

| Aturan | Cara |
|---|---|
| Pinjaman selalu menunjuk alat dan petugas yang ada | foreign key `equipment_id`, `user_id` |
| Alat yang punya riwayat tidak bisa terhapus (AC6) | `ON DELETE RESTRICT` pada `equipment_id` |
| NIM, nama, jumlah, dan waktu pinjam wajib ada | `NOT NULL` |
| Belum kembali dinyatakan dengan kosong, bukan tanggal palsu | `returned_at` nullable |
| Satu NIM tidak punya dua pinjaman aktif untuk alat yang sama (AC4) | `UNIQUE(equipment_id, borrower_nim, active_marker)` |
| Jumlah pinjam minimal 1 | `CHECK (quantity >= 1)`, hanya di MySQL |

`active_marker` dihitung database dari `returned_at` (`CASE WHEN returned_at IS NULL THEN 1 END`).
MySQL tidak punya partial unique index. Karena `NULL` tidak dianggap sama dengan `NULL` pada unique index,
riwayat yang sudah dikembalikan boleh berulang, sedangkan baris aktif tidak boleh kembar.

`CHECK` tidak dipasang di SQLite (dipakai untuk tes) karena SQLite tidak bisa menambah constraint lewat
`ALTER TABLE`; di sana batas minimal 1 dijaga validasi request.

## Aturan yang ditegakkan aplikasi

| Aturan | Alasan tidak di database |
|---|---|
| Maksimal 3 pinjaman aktif per NIM (AC1) | butuh menghitung baris lain; tidak bisa dengan constraint biasa. Permintaan bersamaan dibuat bergiliran dengan kunci per NIM (`Cache::lock`, disimpan di tabel `cache_locks`) |
| Tidak melebihi stok tersedia (AC2) | butuh `SUM` baris lain dan kolom tabel `equipment` |
| `rusak berat` tidak bisa dipinjam (AC3) | bergantung pada tabel lain, dan hanya berlaku saat meminjam |
| Tidak bisa dikembalikan dua kali (AC5) | aturan perubahan keadaan, bukan bentuk data |

Stok tersedia **dihitung** (`equipment.quantity - SUM(loans.quantity yang aktif)`), tidak disimpan,
sehingga tidak ada angka kedua yang bisa tidak sinkron.
