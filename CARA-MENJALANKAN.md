# Cara Menjalankan E-Library Inovexa

Cara termudah: pakai **server bawaan PHP** (`php artisan serve`).
Tidak perlu Laragon, XAMPP, atau MySQL.

## 1. Jalankan

Cara paling gampang: **klik ganda file `jalankan.bat`** di folder ini.

Atau manual lewat PowerShell (dari folder ini):

```powershell
php artisan serve --port=8000
```

Lalu buka browser:

```
http://127.0.0.1:8000
```

Hentikan server dengan `Ctrl + C`.

## 2. Akun untuk login

| Peran | ID | Kata sandi |
|---|---|---|
| Anggota | `INX-2026-8820` (atau NIK `3271040801990002`) | `123456` |
| Admin Pegawai | `admin` | `admin123` |
| Super Admin | `super` | `super123` |

Anggota lain yang terdaftar memakai NIM sebagai ID dan `123456` sebagai sandi
(contoh: `24670095`, `24670089`, `24670104`).

## Halaman login

- Anggota → `/masuk/member`
- Admin Pegawai → `/masuk/admin`
- Super Admin → `/masuk/super`

## 3. Kalau ada masalah

- Butuh **PHP 8.3+**. Cek dengan `php --version` (di komputer ini PHP 8.3.36 sudah terpasang).
- Error "Class not found" / `vendor` hilang:
  ```powershell
  php composer.phar install
  ```
- Perubahan tampilan tidak muncul / halaman error aneh:
  ```powershell
  php artisan optimize:clear
  ```

## Catatan arsitektur

Aplikasi ini **versi session**, bukan database. Data disimpan di session dan
berkas JSON lewat `App\Support\Library`. Karena itu:

- Tidak perlu setup MySQL.
- Data kembali ke kondisi awal kalau session dihapus atau server di-restart.
- File migration, model, policy, dan form request (Book, Loan, Reservation, dll)
  **tidak terpakai** oleh versi ini.

## Alternatif (XAMPP / Laragon)

Letakkan folder ini di dalam `htdocs` (XAMPP) atau `www` (Laragon), lalu buka:

```
http://localhost/<nama-folder>/public/
```

Pastikan PHP yang dipakai 8.3 ke atas.
