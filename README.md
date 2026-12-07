# NutriGym App — Aplikasi Manajemen NutriGym

Aplikasi web sederhana untuk mengelola operasional NutriGym: pencatatan kunjungan
dan pembayaran, penjadwalan piket pengurus, serta pengelolaan peralatan beserta
riwayat perawatannya.

- **Teknologi:** PHP (prosedural) + PostgreSQL + Apache
- **Database:** schema `nutrigym` : 9 tabel, 5 view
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

### a. Halaman Kunjungan — `kunjungan.php`
| Operasi | Keterangan |
|---|---|
| **Create** | Tambah kunjungan pengunjung **terdaftar** atau **baru**; otomatis membuat sesi + pembayaran Rp2.000 |
| **Read** | Daftar kunjungan dengan filter nama/NIM, tanggal, dan sesi |
| **Update** | Ubah data kunjungan (tanggal, sesi, jam, petugas, metode bayar) |
| **Delete** | Hapus kunjungan (pembayaran lalu sesi) |

### b. Halaman Jadwal Piket — `jadwal.php`
| Operasi | Keterangan |
|---|---|
| **Create** | Tambah jadwal staf (hari + shift), termasuk staf pengganti |
| **Read** | Jadwal dikelompokkan per hari dan sesi |
| **Update** | Ubah jadwal atau ubah status kehadiran cepat |
| **Delete** | Hapus jadwal |

### c. Halaman Peralatan — `peralatan.php`
| Operasi | Keterangan |
|---|---|
| **Create** | Tambah alat (nama sama → stok digabung) dan catat perawatan |
| **Read** | Daftar alat + filter kondisi; riwayat perawatan + pencarian |
| **Update** | Ubah data alat dan ubah catatan perawatan |
| **Delete** | Hapus alat (bila tanpa riwayat) dan hapus catatan perawatan |

Ringkas: **3 halaman** dengan CRUD penuh, dilengkapi validasi di PHP dan
constraint di database (Primary Key, Foreign Key, CHECK).

---

## 3. Cara Menjalankan Aplikasi

### Prasyarat
- PHP 8.x
- PostgreSQL (contoh: PostgreSQL 18)
- Apache (XAMPP) atau PHP built-in server
- (opsional) DBeaver untuk mengelola database

### Langkah 1 — Siapkan database
1. Pastikan PostgreSQL berjalan. Jika memakai WSL Kali Linux:
   ```bash
   wsl -d kali-linux -u root service postgresql start
   wsl -d kali-linux -u root pg_isready -h 127.0.0.1 -p 5432
   ```
   Harus muncul: `127.0.0.1:5432 - accepting connections`.
2. Buat database (sekali saja):
   ```bash
   createdb -h 127.0.0.1 -p 5432 -U postgres nutrigym_final_db
   ```
3. Impor skrip **`nutrigym-basdat.sql`**. Skrip ini membuat schema `nutrigym`,
   9 tabel, data contoh, dan 5 view.
   - **Lewat DBeaver:** buka file → pilih koneksi `nutrigym_final_db` → tekan **Alt+X**.
   - **Lewat terminal:**
     ```bash
     psql -h 127.0.0.1 -p 5432 -U postgres -d nutrigym_final_db -f nutrigym-basdat.sql
     ```

   > Skrip diawali `DROP SCHEMA ... CASCADE`, jadi menjalankannya akan menghapus
   > schema `nutrigym` lama lalu membuatnya ulang. Jangan jalankan bila masih ada
   > data yang ingin dipertahankan.

### Langkah 2 — Atur koneksi (`config.php`)
Buat file **`config.php`** di folder yang sama dengan `koneksi.php`:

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

### Langkah 3 — Jalankan aplikasi
- **PHP built-in server** (paling cepat):
  ```bash
  cd nutrigym-basdat
  php -S 127.0.0.1:8000
  ```
- **XAMPP/Apache:** arahkan `DocumentRoot` ke folder proyek ini (contoh VirtualHost
  pada port 8000).

Buka browser: **http://localhost:8000/** — otomatis dialihkan ke halaman Kunjungan.

> Jika port 8000 sudah dipakai Apache/salinan proyek lain, jalankan dengan port
> berbeda, misalnya `php -S 127.0.0.1:8080`, lalu buka `http://localhost:8080/`.

### Verifikasi cepat
```sql
SET search_path TO nutrigym;
SELECT count(*) FROM "Civitas_IPB";    -- 32
SELECT count(*) FROM "Peralatan_Gym";  -- 7
SELECT count(*) FROM "Sesi_Kunjungan"; -- 10

SELECT count(*) FROM information_schema.views
 WHERE table_schema = 'nutrigym';      -- 5
```

Jika angka di atas sesuai, database dan aplikasi siap dipakai.
