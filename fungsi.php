<?php


require_once __DIR__ . '/koneksi.php';

function e($teks)
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

function jalankan($conn, $sql, $params = [])
{
    $hasil = pg_query_params($conn, $sql, $params);
    if ($hasil === false) {
        die('Query gagal: ' . pg_last_error($conn));
    }
    return $hasil;
}

function ambil_semua($hasil)
{
    $data = pg_fetch_all($hasil);
    return $data === false ? [] : $data;
}

function alihkan($tujuan, $pesan = '', $galat = '')
{
    $param = $galat !== '' ? 'galat=' . urlencode($galat) : 'pesan=' . urlencode($pesan);
    header('Location: ' . $tujuan . '?' . $param);
    exit;
}

function ambil_staff($conn)
{
    return ambil_semua(jalankan(
        $conn,
        'SELECT s."idStaff", c."nama", s."jabatan"
           FROM "Staff_NutriGym" s
           JOIN "Civitas_IPB" c ON c."idCivitas" = s."idCivitas"
          ORDER BY c."nama"'
    ));
}

function rupiah($angka)
{
    return 'Rp' . number_format((float) $angka, 0, ',', '.');
}

function pola_ilike($teks)
{
    $teks = trim((string) $teks);
    $teks = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $teks);
    return '%' . $teks . '%';
}

function normalisasi_nama_alat($nama)
{
    return trim(preg_replace('/\s+/u', ' ', (string) $nama));
}

function tanggal_id($tanggal)
{
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];
    $waktu = strtotime((string) $tanggal);
    if (!$waktu) {
        return '-';
    }
    return date('j', $waktu) . ' ' . $bulan[(int) date('n', $waktu)] . ' ' . date('Y', $waktu);
}

function opsi($daftar, $terpilih = '')
{
    foreach ($daftar as $kunci => $label) {
        $nilai = is_int($kunci) ? $label : $kunci;
        $pilih = ((string) $nilai === (string) $terpilih) ? ' selected' : '';
        echo '<option value="' . e($nilai) . '"' . $pilih . '>' . e($label) . '</option>';
    }
}

function galat_nama($nama)
{
    $nama = trim((string) $nama);
    if ($nama === '') {
        return 'Nama wajib diisi.';
    }
    if (!preg_match("/^[\\p{L} .'-]+$/u", $nama)) {
        return 'Nama hanya boleh berisi huruf.';
    }
    return '';
}

function galat_hp($noHandphone)
{
    $noHandphone = trim((string) $noHandphone);
    if ($noHandphone === '') {
        return 'Nomor HP wajib diisi.';
    }
    if (!preg_match('/^[0-9]{10,15}$/', $noHandphone)) {
        return 'Nomor HP harus berupa angka 10-15 digit.';
    }
    return '';
}

function galat_angkatan($angkatan)
{
    $angkatan = trim((string) $angkatan);
    if ($angkatan === '') {
        return 'Angkatan wajib diisi.';
    }
    if (!preg_match('/^[0-9]{1,2}$/', $angkatan)) {
        return 'Angkatan harus berupa angka 1-2 digit (contoh: 61).';
    }
    if ((int) $angkatan < 1) {
        return 'Angkatan minimal 1.';
    }
    return '';
}

function opsi_grup($label, $daftar, $terpilih = '')
{
    echo '<optgroup label="' . e($label) . '">';
    opsi($daftar, $terpilih);
    echo '</optgroup>';
}

function pesan()
{
    if (!empty($_GET['pesan'])) {
        echo '<div class="pesan">' . e($_GET['pesan']) . '</div>';
    }
    if (!empty($_GET['galat'])) {
        echo '<div class="pesan galat">' . e($_GET['galat']) . '</div>';
    }
}

function kepala($judul)
{
    $menu = [
        'kunjungan.php' => 'Kunjungan',
        'jadwal.php'    => 'Jadwal Piket',
        'peralatan.php' => 'Peralatan',
    ];
    $aktif = basename($_SERVER['PHP_SELF']);

    echo '<!DOCTYPE html>';
    echo '<html lang="id">';
    echo '<head>';
    echo '<meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . e($judul) . ' &middot; NutriGym</title>';
    echo '<link rel="preconnect" href="https://fonts.googleapis.com">';
    echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>';
    echo '<link href="https://fonts.googleapis.com/css2?family=Exo:wght@500;600;700&family=Familjen+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">';
    echo '<link rel="stylesheet" href="style.css">';
    echo '</head>';
    echo '<body>';
    echo '<div class="aplikasi">';

    echo '<header class="topbar">';
    echo '<div class="topbar-dalam">';
    echo '<a class="merek" href="kunjungan.php"><img class="logo" src="logo-nutrigym.jpg" alt="Logo NutriGym Club" width="36" height="36"> NutriGym App</a>';
    echo '<nav class="menu">';
    foreach ($menu as $berkas => $label) {
        $kelas = ($berkas === $aktif) ? ' class="aktif"' : '';
        echo '<a href="' . $berkas . '"' . $kelas . '>' . $label . '</a>';
    }
    echo '</nav>';
    echo '</div>';
    echo '</header>';

    echo '<div class="isi">';
    echo '<header class="bar-atas">';
    echo '<h1>' . e($judul) . '</h1>';
    echo '</header>';
    echo '<main class="wadah">';
}

function kaki()
{
    echo '</main>';
    echo '</div>'; 
    echo '</div>'; 
    echo '<dialog id="dialog-konfirmasi" class="dialog-konfirmasi">';
    echo '  <div class="dialog-isi">';
    echo '    <h3>Konfirmasi</h3>';
    echo '    <p id="dialog-pesan">Yakin ingin melanjutkan tindakan ini?</p>';
    echo '    <div class="dialog-aksi">';
    echo '      <button type="button" class="tombol tombol--garis" id="dialog-batal">Batal</button>';
    echo '      <a href="#" class="tombol tombol--bahaya-isi" id="dialog-lanjut">Ya, Hapus</a>';
    echo '    </div>';
    echo '  </div>';
    echo '</dialog>';
    echo '<script>';
    echo '(function(){';
    echo '  var dlg = document.getElementById("dialog-konfirmasi");';
    echo '  var msg = document.getElementById("dialog-pesan");';
    echo '  var ok = document.getElementById("dialog-lanjut");';
    echo '  var no = document.getElementById("dialog-batal");';
    echo '  if (!dlg || !dlg.showModal) return;';
    echo '  document.addEventListener("click", function(e){';
    echo '    var t = e.target.closest("[data-konfirmasi]");';
    echo '    if (!t) return;';
    echo '    e.preventDefault();';
    echo '    msg.textContent = t.getAttribute("data-konfirmasi");';
    echo '    ok.setAttribute("href", t.getAttribute("href"));';
    echo '    ok.textContent = t.getAttribute("data-konfirmasi-ok") || "Ya, Lanjutkan";';
    echo '    dlg.showModal();';
    echo '  });';
    echo '  no.addEventListener("click", function(){ dlg.close(); });';
    echo '  dlg.addEventListener("click", function(e){ if (e.target === dlg) dlg.close(); });';
    echo '})();';
    echo '</script>';
    echo '</body></html>';
}
