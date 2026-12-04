# Panduan Laravel Dusk

Panduan ini digunakan untuk menjalankan pengujian browser lokal SiaGa Bencana. Test Dusk tidak dijalankan oleh `php artisan test` maupun workflow GitHub Actions.

## Prasyarat

- Google Chrome sudah terpasang.
- Dependensi proyek sudah dipasang dengan Composer.
- Jalankan deteksi ChromeDriver yang sesuai dengan versi Chrome:

```bash
php artisan dusk:chrome-driver --detect
```

## Menyiapkan lingkungan Dusk

Buat file `.env.dusk.local` di root proyek pada komputer masing-masing. Jangan masukkan file tersebut ke Git. Contoh isinya:

```dotenv
APP_ENV=local
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=sqlite
DB_DATABASE="C:/Users/Lenovo/Documents/PPL Github/SiaGa-Bencana/database/dusk.sqlite"
SESSION_DRIVER=file
```

Ganti `DB_DATABASE` dengan path absolut ke `database/dusk.sqlite` di komputer masing-masing. Buat file database SQLite kosong satu kali sebelum menjalankan Dusk:

```powershell
New-Item -ItemType File -Path database/dusk.sqlite
```

Pastikan file `.env.dusk.local` dan `database/dusk.sqlite` tidak di-commit.

## Menjalankan test

Buka dua terminal di folder proyek. Di terminal pertama, jalankan server:

```bash
php artisan serve
```

Di terminal kedua, jalankan seluruh test browser:

```bash
php artisan dusk
```

Untuk menjalankan satu file test saja:

```bash
php artisan dusk tests/Browser/NamaTest.php
```

Screenshot yang dibuat saat test browser gagal disimpan di `tests/Browser/screenshots`.

## Aturan test Dusk tim

Test Dusk hanya dibuat untuk PBI Sprint 2. Setiap PIC menambahkan test Dusk untuk PBI-nya sendiri di dalam PR PBI tersebut. Gunakan satu file test per PBI dengan nama `<NamaFitur>Test.php`, simpan di `tests/Browser`, dan jalankan Dusk secara lokal; test Dusk tidak dimasukkan ke GitHub Actions.
