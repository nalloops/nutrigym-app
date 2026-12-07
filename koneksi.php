<?php


date_default_timezone_set('Asia/Jakarta');

$konfig = [];
$fileKonfig = __DIR__ . '/config.php';
if (is_file($fileKonfig)) {
    $isiKonfig = require $fileKonfig;
    if (is_array($isiKonfig)) {
        $konfig = $isiKonfig;
    }
}

$host = getenv('DB_HOST') ?: ($konfig['host'] ?? '127.0.0.1');
$port = getenv('DB_PORT') ?: ($konfig['port'] ?? '5432');
$user = getenv('DB_USER') ?: ($konfig['user'] ?? 'postgres');
$pass = getenv('DB_PASS') ?: ($konfig['pass'] ?? '');
$nama_db = getenv('DB_NAME') ?: ($konfig['dbname'] ?? 'nutrigym_final_db');

$conn = pg_connect("host=$host port=$port dbname=$nama_db user=$user password=$pass");

if (!$conn) {
    die('Koneksi database gagal. Salin config.example.php menjadi config.php '
        . 'lalu isi host/port/user/password/nama database, atau atur variabel '
        . 'lingkungan DB_HOST, DB_PORT, DB_USER, DB_PASS, DB_NAME.');
}

pg_query($conn, "SET TIME ZONE 'Asia/Jakarta'");
pg_query($conn, "SET search_path TO nutrigym, public");

$STATUS_CIVITAS = ['Mahasiswa', 'Tendik'];

$TARIF = [
    'Mahasiswa' => 2000,
    'Tendik'    => 2000,
];

$SESI = [
    'Sesi 1' => 'Sesi 1 (16.30 - 17.30)',
    'Sesi 2' => 'Sesi 2 (17.30 - 19.00)',
];

$METODE_BAYAR = ['Tunai', 'QRIS'];

$SESI_JAM = [
    'Sesi 1' => ['16:30', '17:30'],
    'Sesi 2' => ['17:30', '19:00'],
];

$SHIFT_PIKET = [
    'Sesi 1' => 'Sesi 1 (16.30 - 17.30)',
    'Sesi 2' => 'Sesi 2 (17.30 - 19.00)',
];

$STATUS_HADIR = ['Terjadwal', 'Hadir', 'Tidak Hadir', 'Digantikan'];

$KONDISI_ALAT = ['Baik', 'Perlu Perawatan', 'Rusak'];

$JABATAN = [
    'Ketua',
    'Wakil Ketua',
    'Sekretaris',
    'Wakil Sekretaris',
    'Bendahara',
    'Wakil Bendahara',
    'Divisi Internal',
    'Divisi External',
    'Divisi Multimedia',
];

$FAKULTAS_IPB = [
    'Fakultas Pertanian',
    'Fakultas Perikanan dan Ilmu Kelautan',
    'Fakultas Peternakan',
    'Fakultas Kehutanan dan Lingkungan',
    'Fakultas Teknik dan Teknologi',
    'Fakultas Matematika dan Ilmu Pengetahuan Alam',
    'Fakultas Ekonomi dan Manajemen',
    'Fakultas Ilmu Sosial dan Ekologi Manusia',
    'Fakultas Kedokteran dan Gizi',
    'Sekolah Bisnis',
    'Sekolah Kedokteran Hewan dan Biomedis',
    'Sekolah Sains Data, Matematika dan Informatika',
    'Sekolah Vokasi',
    'Sekolah Pascasarjana',
];

$UNIT_KERJA_IPB = [
    'Direktorat Administrasi Pendidikan dan Penerimaan Mahasiswa Baru',
    'Direktorat Kemahasiswaan dan Pengembangan Karier',
    'Direktorat Kerja Sama Internasional',
    'Direktorat Perencanaan dan Pengembangan',
    'Direktorat Riset dan Inovasi',
    'Direktorat Sarana dan Prasarana',
    'Direktorat Sumber Daya Manusia',
    'Direktorat Sistem dan Teknologi Informasi',
    'Direktorat Keuangan',
    'Biro Akademik dan Kemahasiswaan',
    'Perpustakaan',
    'Lembaga Penelitian dan Pengabdian kepada Masyarakat',
    'Unit Pelaksana Teknis Teknologi Informasi dan Komunikasi',
];
