# NutriGym App : Aplikasi Manajemen NutriGym

Aplikasi web sederhana untuk mengelola operasional NutriGym, meliputi pencatatan kunjungan
dan pembayaran, penjadwalan piket pengurus, serta pengelolaan peralatan beserta
riwayat perawatannya.

- **Teknologi:** PHP (prosedural) + PostgreSQL + Apache
- **Database:** schema `nutrigym` — 9 tabel, 5 view
- **Tarif kunjungan:** Rp2.000

---

## 1. Proses Bisnis Utama

**Pengelolaan operasional gym kampus**, mencakup tiga alur:

1. **Kunjungan & pembayaran** : civitas (mahasiswa/tendik) datang, dicatat sesi
   kunjungannya, lalu membayar tarif tetap **Rp2.000** (Tunai/QRIS). Satu orang
   maksimal satu sesi per hari.
2. **Jadwal piket** : pengurus (staf) dijadwalkan bertugas per hari (Senin–Jumat)
   dan per sesi, termasuk pengaturan staf pengganti serta status kehadiran.
3. **Peralatan & perawatan** : pengelolaan stok alat gym (jumlah, rusak, perlu
   perawatan) dan pencatatan riwayat perawatan oleh staf.

---

## 2. Fitur CRUD yang Diimplementasikan

### a. Halaman Kunjungan : `kunjungan.php`
| Operasi | Keterangan |
|---|---|
| **Create** | Tambah kunjungan pengunjung **terdaftar** atau **baru**; otomatis membuat sesi + pembayaran Rp2.000 |
| **Read** | Daftar kunjungan dengan filter nama/NIM, tanggal, dan sesi |
| **Update** | Ubah data kunjungan (tanggal, sesi, jam, petugas, metode bayar) |
| **Delete** | Hapus kunjungan (pembayaran lalu sesi) |

### b. Halaman Jadwal Piket : `jadwal.php`
| Operasi | Keterangan |
|---|---|
| **Create** | Tambah jadwal staf (hari + shift), termasuk staf pengganti |
| **Read** | Jadwal dikelompokkan per hari dan sesi |
| **Update** | Ubah jadwal atau ubah status kehadiran cepat |
| **Delete** | Hapus jadwal |

### c. Halaman Peralatan : `peralatan.php`
| Operasi | Keterangan |
|---|---|
| **Create** | Tambah alat (nama sama → stok digabung) dan catat perawatan |
| **Read** | Daftar alat + filter kondisi; riwayat perawatan + pencarian |
| **Update** | Ubah data alat dan ubah catatan perawatan |
| **Delete** | Hapus alat (bila tanpa riwayat) dan hapus catatan perawatan |

---

## 3. Cara Menjalankan Aplikasi (Setup Database & Config)

### Langkah-langkah

1. **Siapkan folder proyek.**
   Ekstrak/salin folder proyek ke dalam `C:\xampp\htdocs\` sehingga menjadi
   `C:\xampp\htdocs\nutrigym-basdat`.

2. **Siapkan database lewat DBeaver.**
   Pastikan PostgreSQL sudah berjalan. Buka DBeaver dan buat koneksi PostgreSQL
   (host `127.0.0.1`, port `5432`, user `postgres`), lalu buat database
   `nutrigym_final_db`. Setelah berhasil terhubung, impor skrip
   `nutrigym-basdat.sql` ke koneksi tersebut dan eksekusi seluruh perintahnya
   (buka file → **Alt+X**).

   Skrip ini membuat schema `nutrigym`, 9 tabel, data contoh, dan 5 view.

   > Skrip diawali `DROP SCHEMA ... CASCADE`, jadi schema `nutrigym` lama akan
   > dihapus dan dibuat ulang. Jangan jalankan bila masih ada data yang ingin
   > dipertahankan.

3. **Isi kredensial database.**
   Pada folder `nutrigym-basdat`, salin `config.example.php` menjadi `config.php`,
   lalu isi `user` dan `pass` sesuai kredensial PostgreSQL saat instalasi:

   ```php
   <?php
   return [
       'host'   => '127.0.0.1',
       'port'   => '5432',
       'user'   => 'postgres',
       'pass'   => 'PASSWORD_POSTGRES_KAMU',
       'dbname' => 'nutrigym_final_db',
   ];
   ```

   Alternatif: atur variabel lingkungan `DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASS`,
   dan `DB_NAME` (lebih diprioritaskan daripada `config.php`).

4. **Jalankan Apache.**
   Buka **XAMPP Control Panel**, lalu tekan tombol **Start** pada modul **Apache**.

5. **Buka aplikasi.**
   Akses `http://localhost/nutrigym-basdat/` pada browser. Halaman akan otomatis
   dialihkan ke halaman **Kunjungan**.

6. **Hentikan aplikasi.**
   Kembali ke XAMPP Control Panel dan tekan tombol **Stop** pada modul **Apache**.

> Alternatif tanpa XAMPP: dari folder proyek jalankan `php -S 127.0.0.1:8000`,
> lalu buka `http://localhost:8000/`. Jika port 8000 sudah dipakai, gunakan
> `php -S 127.0.0.1:8080` dan buka `http://localhost:8080/`.
