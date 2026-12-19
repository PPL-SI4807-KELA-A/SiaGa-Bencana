# Panduan Hosting SiaGa Bencana di Vercel dan Supabase

Dokumen ini menjelaskan cara menjalankan SiaGa Bencana secara online. Aplikasi Laravel dijalankan di Vercel memakai runtime komunitas `vercel-php` (PHP 8.3), basis data memakai PostgreSQL di Supabase, dan foto laporan kejadian disimpan di Supabase Storage. Pengembangan lokal tetap memakai MySQL (XAMPP) seperti biasa; kode sudah diuji berjalan di MySQL/SQLite dan PostgreSQL.

Vercel mengambil kode dari branch `production`. Setiap perubahan yang sudah di-merge ke `production` lewat PR `Release Sprint <n>` akan dideploy ulang secara otomatis.

## 1. Menyiapkan Supabase

1. Buat project baru di https://supabase.com (region disarankan Southeast Asia/Singapore) dan simpan password database.
2. Buka **Connect** lalu pilih **Session pooler**. Catat host, port (`5432`), nama database (`postgres`), dan user (`postgres.<project-ref>`). Vercel hanya mendukung IPv4, jadi gunakan Session pooler, bukan Direct connection.
3. Buka **Storage**, buat bucket bernama `laporan-kejadian`, lalu aktifkan **Public bucket** agar foto bisa ditampilkan.
4. Buka **Storage > S3 Connection**, catat Endpoint dan Region, lalu buat **Access key** baru dan simpan Access key ID serta Secret access key.

## 2. Mengisi basis data Supabase dari laptop

Langkah ini dijalankan sekali dari laptop yang sudah berisi kode terbaru branch `main`.

1. Salin `.env` menjadi cadangan, misalnya `copy .env .env.lokal`.
2. Ubah nilai basis data di `.env` ke Supabase:

   ```
   DB_CONNECTION=pgsql
   DB_HOST=<host session pooler>
   DB_PORT=5432
   DB_DATABASE=postgres
   DB_USERNAME=postgres.<project-ref>
   DB_PASSWORD=<password database>
   DB_SSLMODE=require
   ```

3. Jalankan migration dan akun petugas:

   ```
   php artisan config:clear
   php artisan migrate --force
   php artisan db:seed --class=PetugasSeeder --force
   ```

4. Ganti kata sandi akun petugas karena situs dapat diakses publik dan kata sandi bawaan seeder (`password`) tidak aman:

   ```
   php artisan tinker --execute="App\Models\User::query()->update(['password' => bcrypt('<kata sandi baru>')]);"
   ```

5. Isi data demo dengan membuka **SQL Editor** di Supabase, menempelkan isi file `data_demo_sprint1_2_postgres.sql` (dibagikan terpisah, tidak di-commit), lalu klik **Run**.
6. Kembalikan `.env` lokal ke MySQL, misalnya `copy .env.lokal .env`, lalu `php artisan config:clear`.

## 3. Menyiapkan Vercel

1. Masuk ke https://vercel.com dengan akun GitHub, pilih **Add New > Project**, lalu impor repository `PPL-SI4807-KELA-A/SiaGa-Bencana`.
2. Framework Preset: **Other**. Root Directory: `./`. Build Command dan Output Directory dibiarkan kosong.
3. Isi **Environment Variables** berikut (nilai non-rahasia lain sudah ada di `vercel.json`):

   | Nama | Isi |
   | --- | --- |
   | `APP_KEY` | Hasil `php artisan key:generate --show` |
   | `APP_URL` | URL Vercel, misalnya `https://siaga-bencana.vercel.app` |
   | `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Sama seperti langkah 2 |
   | `DB_SSLMODE` | `require` |
   | `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY` | Access key S3 Supabase |
   | `AWS_DEFAULT_REGION` | Region dari halaman S3 Connection |
   | `AWS_BUCKET` | `laporan-kejadian` |
   | `AWS_ENDPOINT` | `https://<project-ref>.supabase.co/storage/v1/s3` |
   | `AWS_URL` | `https://<project-ref>.supabase.co/storage/v1/object/public/laporan-kejadian` |

4. Buka **Settings > Git** dan ubah **Production Branch** menjadi `production`, lalu lakukan **Redeploy**.

## 4. Pengecekan setelah deploy

1. Buka URL Vercel: halaman Posko Aktif tampil.
2. Login sebagai `admin@siagabencana.test` dengan kata sandi baru, pastikan Dasbor tampil.
3. Kirim satu laporan kejadian dengan foto, lalu pastikan foto tampil di halaman detail laporan.

Jika halaman menampilkan error 500, buka **Vercel > Deployments > Logs** untuk melihat pesan errornya. Kunci rahasia (`APP_KEY`, password basis data, dan access key S3) hanya disimpan di Environment Variables Vercel dan tidak boleh di-commit ke repository.
