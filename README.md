# Web Pencatatan Uang Harian

## PRD Singkat
- **Tujuan:** mencatat pemasukan dan pengeluaran harian serta memantau saldo.
- **Target pengguna:** mahasiswa.
- **Fitur utama:** tambah, lihat, ubah, hapus transaksi; total pemasukan, total pengeluaran, sisa saldo; pesan sukses/gagal.
- **Responsif:** Mobile First, rapi di 375px dan minimal 768px.
- **Batasan teknis (wajib dipatuhi, termasuk saat memakai AI):** HTML semantik, CSS murni, JavaScript murni, PHP murni, MySQL. Dilarang framework back end (Laravel, CodeIgniter, Symfony, dll.), bahasa back end selain PHP, Firebase/Supabase, serta localStorage, sessionStorage, atau array statis untuk data transaksi. Semua kueri berisi data pengguna memakai Prepared Statements.

## Pembagian Tugas
| Nama | Peran | Bagian |
|---|---|---|
| Rifyah al-azizah | Lead Back End | `database/`, `backend/` |
| Jaezah Rahma Aulia | Back End dan Integrasi JS | `assets/js/` |
| Muthmainnah Nur Khair| Lead Front End dan Presentasi | `index.html`, `assets/css/` |

## Kontrak API
| Operasi | Metode | File | Data dikirim | Status |
|---|---|---|---|---|
| Lihat | GET | `backend/api/read.php` | opsional `?jenis=` dan `?bulan=` | 200, 400 |
| Tambah | POST | `backend/api/create.php` | keterangan, nominal, jenis, tanggal, kategori | 201, 400 |
| Ubah | PUT/POST | `backend/api/update.php` | id, keterangan, nominal, jenis, tanggal, kategori | 200, 400, 404 |
| Hapus | DELETE/POST | `backend/api/delete.php` | id | 200, 400, 404 |

Data dikirim sebagai JSON (`Content-Type: application/json`). Metode salah dibalas 405, kesalahan server 500.

- `jenis`: `pemasukan` atau `pengeluaran`
- `tanggal`: `YYYY-MM-DD`
- `nominal`: bilangan bulat positif

Contoh respons `read.php`:
```json
{
  "sukses": true,
  "pesan": "Data berhasil diambil.",
  "data": {
    "transaksi": [
      { "id": 1, "keterangan": "Uang saku bulanan", "nominal": 1500000, "jenis": "pemasukan", "tanggal": "2026-12-01" }
    ],
    "ringkasan": { "total_pemasukan": 1500000, "total_pengeluaran": 0, "saldo": 1500000 }
  }
}
```

`read.php` dan `ekspor.php` menerima `?bulan=YYYY-MM` (opsional).

| Fitur | File | Metode dan data |
|---|---|---|
| Kategori | `kategori.php` | GET |
| Anggaran | `anggaran.php` | GET `?bulan=`; POST/PUT: bulan, batas; DELETE: bulan |
| Target | `target.php` | GET; POST: nama, nominal_target, terkumpul; PUT: id + data POST; DELETE: id |
| Rekap | `rekap.php` | GET `?bulan=` |
| Ekspor CSV | `ekspor.php` | GET |

## Autentikasi
Semua endpoint transaksi dan fitur wajib login (401 jika belum). Sesi PHP, diperiksa oleh `backend/middleware/auth.php`.

| Endpoint | Metode | Data |
|---|---|---|
| `auth.php?aksi=sesi` | GET | - |
| `auth.php?aksi=daftar` | POST | nama, email, password (8-72 karakter) |
| `auth.php?aksi=masuk` | POST | email, password |
| `auth.php?aksi=keluar` | POST | `{}` |

Akun contoh: mahasiswa@kelompok4.test / Mahasiswa#123

## Cara Menjalankan Lokal
1. Taruh folder proyek di `C:\xampp\htdocs\web_pencatatan_uang`.
2. Nyalakan Apache dan MySQL di XAMPP.
3. Buka phpMyAdmin, lalu impor `database/pencatatan_uang.sql` (database: `db_pencatatan_uang`).
4. Cek koneksi di `backend/config/koneksi.php` (default: user `root`, tanpa password).
5. Buka `http://localhost/web_pencatatan_uang/`.
