<?php


require __DIR__ . '/fungsi.php';

$galat          = '';
$aksi           = $_POST['aksi'] ?? '';
$sumberTerpilih = $_POST['sumberPengunjung'] ?? 'terdaftar';
$isiBaru        = [
    'nomorInduk'    => $_POST['nomorInduk'] ?? '',
    'nama'          => $_POST['nama'] ?? '',
    'fakultas'      => $_POST['fakultas'] ?? '',
    'statusCivitas' => $_POST['statusCivitas'] ?? 'Mahasiswa',
];
$fakultasDikenal = in_array($isiBaru['fakultas'], $FAKULTAS_IPB, true)
    || in_array($isiBaru['fakultas'], $UNIT_KERJA_IPB, true);

if ($aksi === 'tambah') {
    $sumber       = $_POST['sumberPengunjung'] ?? 'terdaftar';
    $idPengunjung = (int) ($_POST['idPengunjung'] ?? 0);
    $tanggal      = $_POST['tanggal'] ?? '';
    $jamMasuk     = $_POST['jamMasuk'] ?? '';
    $sesi         = $_POST['kategoriSesi'] ?? '';
    $idStaff      = (int) ($_POST['idStaff'] ?? 0);
    $metode       = $_POST['metode'] ?? '';
    $nomorInduk   = trim($_POST['nomorInduk'] ?? '');
    $nama         = trim($_POST['nama'] ?? '');
    $fakultas     = trim($_POST['fakultas'] ?? '');
    $status       = $_POST['statusCivitas'] ?? 'Mahasiswa';

    if ($idStaff < 1 || $tanggal === '' || $jamMasuk === '') {
        $galat = 'Petugas, tanggal, dan jam masuk wajib diisi.';
    } elseif (!in_array($sumber, ['terdaftar', 'baru'], true)) {
        $galat = 'Jenis pengunjung tidak valid.';
    } elseif ($sumber === 'terdaftar' && $idPengunjung < 1) {
        $galat = 'Pilih pengunjung terdaftar, atau pilih "Pengunjung baru".';
    } elseif ($sumber === 'baru' && ($nomorInduk === '' || $nama === '' || $fakultas === '')) {
        $galat = 'Nomor induk, nama, dan fakultas/unit kerja wajib diisi untuk pengunjung baru.';
    } elseif ($sumber === 'baru' && galat_nama($nama) !== '') {
        $galat = galat_nama($nama);
    } elseif ($sumber === 'baru' && !in_array($status, $STATUS_CIVITAS, true)) {
        $galat = 'Status civitas tidak valid.';
    } elseif ($sumber === 'baru' && !$fakultasDikenal) {
        $galat = 'Fakultas/unit kerja tidak valid.';
    } elseif (!array_key_exists($sesi, $SESI)) {
        $galat = 'Sesi tidak valid.';
    } elseif (!preg_match('/^\d{2}:\d{2}$/', $jamMasuk)) {
        $galat = 'Format jam masuk tidak valid.';
    } elseif (isset($SESI_JAM[$sesi]) && ($jamMasuk < $SESI_JAM[$sesi][0] || $jamMasuk >= $SESI_JAM[$sesi][1])) {
        $galat = 'Jam masuk harus di dalam rentang ' . $SESI[$sesi] . '.';
    } elseif (!in_array($metode, $METODE_BAYAR, true)) {
        $galat = 'Metode pembayaran tidak valid.';
    } else {
        $petugas = pg_fetch_assoc(jalankan($conn, 'SELECT "idStaff" FROM "Staff_NutriGym" WHERE "idStaff" = $1', [$idStaff]));
        if (!$petugas) {
            $galat = 'Petugas tidak ditemukan. Pilih petugas dari daftar yang tersedia.';
        } elseif ($sumber === 'terdaftar') {
            $pengunjung = pg_fetch_assoc(jalankan($conn, 'SELECT "statusCivitas" FROM "Pengunjung_IPB" WHERE "idPengunjung" = $1', [$idPengunjung]));
            if (!$pengunjung) {
                $galat = 'Pengunjung tidak ditemukan.';
            } else {
                $status = $pengunjung['statusCivitas'];
            }
        } else {
            $duplikat = (int) pg_fetch_result(jalankan($conn, 'SELECT COUNT(*) FROM "Civitas_IPB" WHERE "nomorInduk" = $1', [$nomorInduk]), 0, 0);
            if ($duplikat > 0) {
                $galat = 'Nomor induk sudah terdaftar. Pilih pengunjung terdaftar atau gunakan nomor induk lain.';
            }
        }

        if ($galat === '') {
            $nominal = $TARIF[$status] ?? 0;
            pg_query($conn, 'BEGIN');
            $berhasil = true;

            if ($sumber === 'baru') {
                $resCiv = pg_query_params($conn, 'INSERT INTO "Civitas_IPB" ("nomorInduk", "nama") VALUES ($1, $2) RETURNING "idCivitas"', [$nomorInduk, $nama]);
                if ($resCiv === false) {
                    $berhasil = false;
                    $galat    = 'Gagal menyimpan data civitas. Nomor induk mungkin sudah terdaftar.';
                } else {
                    $idCiv = (int) pg_fetch_result($resCiv, 0, 0);
                    $resP  = pg_query_params(
                        $conn,
                        'INSERT INTO "Pengunjung_IPB" ("idCivitas", "fakultas", "statusCivitas") VALUES ($1, $2, $3) RETURNING "idPengunjung"',
                        [$idCiv, $fakultas, $status]
                    );
                    if ($resP === false) {
                        $berhasil = false;
                        $galat    = 'Gagal menyimpan data pengunjung baru.';
                    } else {
                        $idPengunjung = (int) pg_fetch_result($resP, 0, 0);
                    }
                }
            }

            $hasil = $berhasil ? pg_query_params(
                $conn,
                'INSERT INTO "Sesi_Kunjungan" ("idPengunjung", "tanggalKunjungan", "jamMasuk", "kategoriSesi", "idStaff") VALUES ($1, $2, $3, $4, $5)',
                [$idPengunjung, $tanggal, $jamMasuk, $sesi, $idStaff]
            ) : false;

            $hasil2 = $hasil ? pg_query_params(
                $conn,
                'INSERT INTO "Transaksi_Pembayaran" ("idPengunjung", "tanggalKunjungan", "metodePembayaran", "nominal", "idStaff") VALUES ($1, $2, $3, $4, $5)',
                [$idPengunjung, $tanggal, $metode, $nominal, $idStaff]
            ) : false;

            if ($hasil === false) {
                pg_query($conn, 'ROLLBACK');
                $galat = $galat ?: 'Gagal menyimpan. Pengunjung ini mungkin sudah tercatat pada tanggal tersebut.';
            } elseif ($hasil2 === false) {
                pg_query($conn, 'ROLLBACK');
                $galat = 'Gagal menyimpan pembayaran.';
            } else {
                pg_query($conn, 'COMMIT');
                alihkan('kunjungan.php', $sumber === 'baru' ? 'Pengunjung baru dan kunjungan berhasil dicatat.' : 'Kunjungan berhasil dicatat.');
            }
        }
    }
}

if ($aksi === 'ubah') {
    $idPengunjung = (int) ($_POST['idPengunjung'] ?? 0);
    $tanggalLama  = trim($_POST['tanggalLama'] ?? '');
    $nama         = trim($_POST['nama'] ?? '');
    $tanggal      = trim($_POST['tanggal'] ?? '');
    $sesi         = $_POST['kategoriSesi'] ?? '';
    $jamMasuk     = $_POST['jamMasuk'] ?? '';
    $idStaff      = (int) ($_POST['idStaff'] ?? 0);
    $metode       = $_POST['metode'] ?? '';

    if ($idPengunjung < 1 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalLama)) {
        $galat = 'Data kunjungan tidak valid.';
    } elseif ($nama === '') {
        $galat = 'Nama wajib diisi.';
    } elseif (mb_strlen($nama) > 100) {
        $galat = 'Nama maksimal 100 karakter.';
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
        $galat = 'Tanggal kunjungan tidak valid.';
    } elseif (!array_key_exists($sesi, $SESI)) {
        $galat = 'Sesi tidak valid.';
    } elseif (!preg_match('/^\d{2}:\d{2}$/', $jamMasuk)) {
        $galat = 'Format jam masuk tidak valid.';
    } elseif (isset($SESI_JAM[$sesi]) && ($jamMasuk < $SESI_JAM[$sesi][0] || $jamMasuk >= $SESI_JAM[$sesi][1])) {
        $galat = 'Jam masuk harus di dalam rentang ' . $SESI[$sesi] . '.';
    } elseif (!in_array($metode, $METODE_BAYAR, true)) {
        $galat = 'Metode pembayaran tidak valid.';
    } else {
        $petugas   = pg_fetch_assoc(jalankan($conn, 'SELECT "idStaff" FROM "Staff_NutriGym" WHERE "idStaff" = $1', [$idStaff]));
        $kunjungan = pg_fetch_assoc(jalankan(
            $conn,
            'SELECT p."idCivitas", p."statusCivitas"
               FROM "Sesi_Kunjungan" s
               JOIN "Pengunjung_IPB" p ON p."idPengunjung" = s."idPengunjung"
              WHERE s."idPengunjung" = $1 AND s."tanggalKunjungan" = $2',
            [$idPengunjung, $tanggalLama]
        ));

        if (!$petugas) {
            $galat = 'Petugas tidak ditemukan. Pilih petugas dari daftar yang tersedia.';
        } elseif (!$kunjungan) {
            $galat = 'Data kunjungan tidak ditemukan. Muat ulang halaman lalu coba lagi.';
        } else {
            
            $nominal = $TARIF[$kunjungan['statusCivitas']] ?? 0;

            pg_query($conn, 'BEGIN');
            $ubahCiv = pg_query_params(
                $conn,
                'UPDATE "Civitas_IPB" SET "nama" = $2 WHERE "idCivitas" = $1',
                [$kunjungan['idCivitas'], $nama]
            );
            

            $ubahSesi = $ubahCiv ? pg_query_params(
                $conn,
                'UPDATE "Sesi_Kunjungan"
                    SET "tanggalKunjungan" = $3, "jamMasuk" = $4,
                        "kategoriSesi" = $5, "idStaff" = $6
                  WHERE "idPengunjung" = $1 AND "tanggalKunjungan" = $2',
                [$idPengunjung, $tanggalLama, $tanggal, $jamMasuk, $sesi, $idStaff]
            ) : false;
            $ubahBayar = $ubahSesi ? pg_query_params(
                $conn,
                'UPDATE "Transaksi_Pembayaran"
                    SET "tanggalTransaksi" = $2, "metodePembayaran" = $3,
                        "nominal" = $4, "idStaff" = $5
                  WHERE "idPengunjung" = $1 AND "tanggalKunjungan" = $2',
                [$idPengunjung, $tanggal, $metode, $nominal, $idStaff]
            ) : false;

            if ($ubahBayar === false) {
                pg_query($conn, 'ROLLBACK');
                $galat = 'Gagal mengubah kunjungan. Pastikan tanggal baru belum dipakai pengunjung yang sama.';
            } else {
                pg_query($conn, 'COMMIT');
                alihkan('kunjungan.php', 'Data kunjungan berhasil diubah.');
            }
        }
    }
}

if (isset($_GET['hapus'])) {
    $idp = (int) $_GET['hapus'];
    $tgl = $_GET['tgl'] ?? '';
    if ($idp < 1 || $tgl === '') {
        alihkan('kunjungan.php', '', 'Data kunjungan tidak valid.');
    }
    pg_query($conn, 'BEGIN');
    $h1 = pg_query_params($conn, 'DELETE FROM "Transaksi_Pembayaran" WHERE "idPengunjung" = $1 AND "tanggalKunjungan" = $2', [$idp, $tgl]);
    $h2 = $h1 ? pg_query_params($conn, 'DELETE FROM "Sesi_Kunjungan" WHERE "idPengunjung" = $1 AND "tanggalKunjungan" = $2', [$idp, $tgl]) : false;
    if ($h1 === false || $h2 === false) {
        pg_query($conn, 'ROLLBACK');
        alihkan('kunjungan.php', '', 'Gagal menghapus kunjungan.');
    }
    pg_query($conn, 'COMMIT');
    alihkan('kunjungan.php', 'Kunjungan dihapus.');
}

$pengunjungList = ambil_semua(jalankan(
    $conn,
    'SELECT p."idPengunjung", c."nomorInduk", c."nama", p."statusCivitas"
       FROM "Pengunjung_IPB" p JOIN "Civitas_IPB" c ON c."idCivitas" = p."idCivitas" ORDER BY c."nama"'
));
$staffList = ambil_staff($conn);

$ubahKunjungan = null;
$kunciUbah     = null;
if (isset($_GET['ubah'])) {
    $idUbah  = (int) $_GET['ubah'];
    $tglUbah = $_GET['tgl'] ?? '';
    if ($idUbah > 0 && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglUbah)) {
        $kunciUbah = [$idUbah, $tglUbah];
    } else {
        $galat = 'Data kunjungan tidak valid.';
    }
} elseif ($aksi === 'ubah' && $galat !== '') {
    $tglLamaPost = $_POST['tanggalLama'] ?? '';
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglLamaPost)) {
        $kunciUbah = [(int) ($_POST['idPengunjung'] ?? 0), $tglLamaPost];
    }
}
if ($kunciUbah) {
    $basisUbah = pg_fetch_assoc(jalankan(
        $conn,
        'SELECT v."idPengunjung", v."tanggalKunjungan", v."nama", v."nomorInduk",
                v."statusCivitas", v."kategoriSesi", v."jamMasuk",
                v."idStaff", b."metodePembayaran"
           FROM v_kunjungan_harian v
           JOIN "Transaksi_Pembayaran" b
             ON b."idPengunjung" = v."idPengunjung" AND b."tanggalKunjungan" = v."tanggalKunjungan"
          WHERE v."idPengunjung" = $1 AND v."tanggalKunjungan" = $2',
        $kunciUbah
    ));
    if ($basisUbah) {
        $ubahKunjungan = $basisUbah;
        
        $ubahKunjungan['tanggalForm'] = substr($basisUbah['tanggalKunjungan'], 0, 10);
        if ($aksi === 'ubah' && $galat !== '') {
            
            $ubahKunjungan['nama']             = $_POST['nama'] ?? $basisUbah['nama'];
            $ubahKunjungan['tanggalForm']      = $_POST['tanggal'] ?? $ubahKunjungan['tanggalForm'];
            $ubahKunjungan['kategoriSesi']     = $_POST['kategoriSesi'] ?? $basisUbah['kategoriSesi'];
            $ubahKunjungan['jamMasuk']         = $_POST['jamMasuk'] ?? $basisUbah['jamMasuk'];
            $ubahKunjungan['idStaff']          = $_POST['idStaff'] ?? $basisUbah['idStaff'];
            $ubahKunjungan['metodePembayaran'] = $_POST['metode'] ?? $basisUbah['metodePembayaran'];
        }
    } elseif (isset($_GET['ubah'])) {
        $galat = 'Data kunjungan tidak ditemukan.';
    }
}

$filterTanggal = $_GET['tanggal'] ?? '';
$filterSesi    = $_GET['sesi'] ?? '';
$filterCari    = trim($_GET['q'] ?? '');
$syarat = [];
$nilai  = [];
if ($filterCari !== '') {
    $nilai[]  = pola_ilike($filterCari);
    $syarat[] = '(v."nama" ILIKE $' . count($nilai) . ' OR v."nomorInduk" ILIKE $' . count($nilai) . ')';
}
if ($filterTanggal !== '') {
    $nilai[]  = $filterTanggal;
    $syarat[] = 'v."tanggalKunjungan" = $' . count($nilai);
}
if ($filterSesi !== '') {
    $nilai[]  = $filterSesi;
    $syarat[] = 'v."kategoriSesi" = $' . count($nilai);
}
$sql = 'SELECT v."idPengunjung", v."tanggalKunjungan", v."nama", v."nomorInduk",
               v."statusCivitas", v."kategoriSesi", v."jamMasuk", v."namaStaff",
               b."metodePembayaran", b."nominal"
          FROM v_kunjungan_harian v
          JOIN "Transaksi_Pembayaran" b
            ON b."idPengunjung" = v."idPengunjung" AND b."tanggalKunjungan" = v."tanggalKunjungan"'
     . ($syarat ? ' WHERE ' . implode(' AND ', $syarat) : '')
     . ' ORDER BY v."tanggalKunjungan" DESC, v."jamMasuk" DESC LIMIT 100';

$daftar = ambil_semua(jalankan($conn, $sql, $nilai));

kepala('Data Kunjungan');
pesan();
if ($galat !== '') {
    echo '<div class="pesan galat">' . e($galat) . '</div>';
}
?>

<?php if ($ubahKunjungan): ?>
<div class="kartu kartu--ubah" id="ubah">
    <h2>Ubah Kunjungan</h2>
    <p class="keterangan" style="margin:0 0 .75rem">
        Perbaiki data yang salah tercatat: nama, tanggal, sesi, jam masuk, petugas, atau metode pembayaran.
        Nominal dihitung ulang otomatis dari status civitas.
    </p>
    <form method="post">
        <input type="hidden" name="aksi" value="ubah">
        <input type="hidden" name="idPengunjung" value="<?= e($ubahKunjungan['idPengunjung']) ?>">
        <input type="hidden" name="tanggalLama" value="<?= e(substr($ubahKunjungan['tanggalKunjungan'], 0, 10)) ?>">
        <div class="baris">
            <div class="lebar-2">
                <label for="ubahNama">Nama Pengunjung</label>
                <input class="isian" type="text" id="ubahNama" name="nama" required
                       title="Nama hanya boleh berisi huruf" value="<?= e($ubahKunjungan['nama']) ?>">
                <p class="keterangan" style="margin:.35rem 0 0">
                    <?= e($ubahKunjungan['nomorInduk']) ?> &middot; <?= e($ubahKunjungan['statusCivitas']) ?>
                    &middot; tarif <?= e(rupiah($TARIF[$ubahKunjungan['statusCivitas']] ?? 0)) ?>
                </p>
            </div>
            <div>
                <label for="ubahTanggal">Tanggal</label>
                <input class="isian" type="date" id="ubahTanggal" name="tanggal" required
                       value="<?= e($ubahKunjungan['tanggalForm']) ?>">
            </div>
            <div>
                <label for="ubahSesi">Sesi</label>
                <select class="isian" id="ubahSesi" name="kategoriSesi" required><?php opsi($SESI, $ubahKunjungan['kategoriSesi']); ?></select>
            </div>
            <div>
                <label for="ubahJamMasuk">Jam Masuk</label>
                <input class="isian" type="time" id="ubahJamMasuk" name="jamMasuk" required
                       min="16:30" max="19:00" step="60"
                       value="<?= e(substr($ubahKunjungan['jamMasuk'], 0, 5)) ?>">
            </div>
            <div>
                <label for="ubahStaff">Petugas</label>
                <select class="isian" id="ubahStaff" name="idStaff" required>
                    <option value="">-- pilih petugas --</option>
                    <?php foreach ($staffList as $s): ?>
                        <option value="<?= e($s['idStaff']) ?>" <?= (string) $ubahKunjungan['idStaff'] === (string) $s['idStaff'] ? 'selected' : '' ?>>
                            <?= e($s['nama']) ?> &middot; <?= e($s['jabatan']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="ubahMetode">Metode Bayar</label>
                <select class="isian" id="ubahMetode" name="metode" required><?php opsi($METODE_BAYAR, $ubahKunjungan['metodePembayaran']); ?></select>
            </div>
        </div>
        <div class="aksi-form">
            <button class="tombol" type="submit">Simpan Perubahan</button>
            <a class="tombol tombol--garis" href="kunjungan.php">Batal</a>
        </div>
    </form>
</div>
<?php endif; ?>

<div class="kartu">
    <h2>Catat Kunjungan Baru</h2>
    <?php if (!$staffList): ?>
        <p class="kosong">Tambahkan dulu data staf sebelum mencatat kunjungan.</p>
    <?php else: ?>
        <form method="post">
            <input type="hidden" name="aksi" value="tambah">
            <div class="pilih-sumber">
                <label><input type="radio" name="sumberPengunjung" value="terdaftar" <?= $sumberTerpilih === 'terdaftar' ? 'checked' : '' ?>> Pengunjung terdaftar</label>
                <label><input type="radio" name="sumberPengunjung" value="baru" <?= $sumberTerpilih === 'baru' ? 'checked' : '' ?>> Pengunjung baru</label>
            </div>

            <div id="grupTerdaftar" <?= $sumberTerpilih === 'baru' ? 'hidden' : '' ?>>
                <div class="baris">
                    <div class="lebar-2">
                        <?php
                        $idTerpilih   = (string) ($_POST['idPengunjung'] ?? '');
                        $teksTerpilih = '';
                        foreach ($pengunjungList as $p) {
                            if ((string) $p['idPengunjung'] === $idTerpilih) {
                                $teksTerpilih = $p['nama'] . ' (' . $p['nomorInduk'] . ' · ' . $p['statusCivitas'] . ')';
                                break;
                            }
                        }
                        ?>
                        <label for="cariPengunjung">Cari Pengunjung Terdaftar (Nama / NIM / NIP)</label>
                        <input type="hidden" id="idPengunjung" name="idPengunjung" value="<?= e($idTerpilih) ?>">
                        <input class="isian" type="text" id="cariPengunjung" list="daftar-pengunjung"
                               placeholder="Ketik nama atau nomor induk..." autocomplete="off" value="<?= e($teksTerpilih) ?>">
                        <datalist id="daftar-pengunjung">
                            <?php foreach ($pengunjungList as $p): ?>
                                <option value="<?= e($p['nama'] . ' (' . $p['nomorInduk'] . ' · ' . $p['statusCivitas'] . ')') ?>" data-id="<?= e($p['idPengunjung']) ?>"></option>
                            <?php endforeach; ?>
                        </datalist>
                        <?php if (!$pengunjungList): ?>
                            <p class="keterangan" style="margin:.35rem 0 0">Belum ada pengunjung terdaftar. Pilih "Pengunjung baru".</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div id="grupBaru" <?= $sumberTerpilih === 'baru' ? '' : 'hidden' ?>>
                <div class="baris">
                    <div>
                        <label for="nomorInduk">Nomor Induk (NIM/NIP)</label>
                        <input class="isian" type="text" id="nomorInduk" name="nomorInduk" value="<?= e($isiBaru['nomorInduk']) ?>">
                    </div>
                    <div>
                        <label for="nama">Nama</label>
                        <input class="isian" type="text" id="nama" name="nama" title="Nama hanya boleh berisi huruf" value="<?= e($isiBaru['nama']) ?>">
                    </div>
                    <div>
                        <label for="statusCivitas">Status</label>
                        <select class="isian" id="statusCivitas" name="statusCivitas"><?php opsi($STATUS_CIVITAS, $isiBaru['statusCivitas']); ?></select>
                    </div>
                    <div>
                        <label for="fakultas">Fakultas / Unit Kerja</label>
                        <select class="isian" id="fakultas" name="fakultas">
                            <option value="">-- pilih fakultas / unit kerja --</option>
                            <?php if ($isiBaru['fakultas'] !== '' && !$fakultasDikenal): ?>
                                <optgroup label="Nilai tersimpan"><?php opsi([$isiBaru['fakultas']], $isiBaru['fakultas']); ?></optgroup>
                            <?php endif; ?>
                            <?php opsi_grup('Fakultas / Sekolah IPB (Mahasiswa)', $FAKULTAS_IPB, $isiBaru['fakultas']); ?>
                            <?php opsi_grup('Unit Kerja IPB (Tendik)', $UNIT_KERJA_IPB, $isiBaru['fakultas']); ?>
                        </select>
                    </div>
                </div>
            </div>

            <div class="baris">
                <div>
                    <label for="tanggal">Tanggal</label>
                    <input class="isian" type="date" id="tanggal" name="tanggal" required value="<?= e($_POST['tanggal'] ?? date('Y-m-d')) ?>">
                </div>
                <div>
                    <label for="jamMasuk">Jam Masuk</label>
                    <input class="isian" type="time" id="jamMasuk" name="jamMasuk" required min="16:30" max="19:00" step="60" value="<?= e($_POST['jamMasuk'] ?? '16:30') ?>">
                </div>
                <div>
                    <label for="kategoriSesi">Sesi</label>
                    <select class="isian" id="kategoriSesi" name="kategoriSesi" required><?php opsi($SESI, $_POST['kategoriSesi'] ?? ''); ?></select>
                </div>
                <div>
                    <label for="idStaff">Petugas</label>
                    <select class="isian" id="idStaff" name="idStaff" required>
                        <option value="">-- pilih petugas --</option>
                        <?php foreach ($staffList as $s): ?>
                            <option value="<?= e($s['idStaff']) ?>" <?= (string) ($_POST['idStaff'] ?? '') === (string) $s['idStaff'] ? 'selected' : '' ?>>
                                <?= e($s['nama']) ?> &middot; <?= e($s['jabatan']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="metode">Metode Bayar</label>
                    <select class="isian" id="metode" name="metode" required><?php opsi($METODE_BAYAR, $_POST['metode'] ?? ''); ?></select>
                </div>
            </div>
            <div class="aksi-form"><button class="tombol" type="submit">Simpan Kunjungan</button></div>
        </form>

        <script>
        (function () {
            var radio = document.querySelectorAll('input[name="sumberPengunjung"]');
            var grupTerdaftar = document.getElementById('grupTerdaftar');
            var grupBaru = document.getElementById('grupBaru');
            var inputCari = document.getElementById('cariPengunjung');
            var hiddenId = document.getElementById('idPengunjung');
            var daftar = document.getElementById('daftar-pengunjung');

            function atur() {
                var pilih = document.querySelector('input[name="sumberPengunjung"]:checked');
                var baru = pilih && pilih.value === 'baru';
                grupTerdaftar.hidden = baru;
                grupBaru.hidden = !baru;
                grupTerdaftar.querySelectorAll('input, select').forEach(function (el) { el.disabled = baru; });
                grupBaru.querySelectorAll('input, select').forEach(function (el) { el.disabled = !baru; });
            }
            function sinkron() {
                if (!inputCari || !hiddenId || !daftar) return;
                hiddenId.value = '';
                var teks = inputCari.value.trim().toLowerCase();
                daftar.querySelectorAll('option').forEach(function (opt) {
                    if (opt.value.trim().toLowerCase() === teks) {
                        hiddenId.value = opt.getAttribute('data-id') || '';
                    }
                });
            }
            if (inputCari) {
                inputCari.addEventListener('input', sinkron);
                inputCari.addEventListener('change', sinkron);
            }
            radio.forEach(function (el) { el.addEventListener('change', atur); });
            atur();
        })();
        </script>
    <?php endif; ?>
</div>

<div class="kartu">
    <h2>Riwayat Kunjungan</h2>
    <form method="get" class="cari">
        <input class="isian" type="text" name="q" placeholder="Cari nama atau nomor induk..." value="<?= e($filterCari) ?>">
        <input class="isian" type="date" name="tanggal" value="<?= e($filterTanggal) ?>">
        <select class="isian" name="sesi"><option value="">Semua sesi</option><?php opsi(array_keys($SESI), $filterSesi); ?></select>
        <button class="tombol" type="submit">Cari</button>
        <?php if ($filterCari !== '' || $filterTanggal !== '' || $filterSesi !== ''): ?><a class="tombol tombol--garis" href="kunjungan.php">Reset</a><?php endif; ?>
    </form>

    <?php if (!$daftar): ?>
        <p class="kosong">Belum ada kunjungan yang cocok dengan pencarian/filter.</p>
    <?php else: ?>
        <div class="tabel-bungkus">
            <table>
                <thead><tr><th>Pengunjung</th><th>Tanggal / Sesi</th><th>Jam Masuk</th><th>Petugas</th><th>Pembayaran</th><th class="kanan">Aksi</th></tr></thead>
                <tbody>
                <?php foreach ($daftar as $baris): ?>
                    <tr>
                        <td><div class="utama"><?= e($baris['nama']) ?></div><small><?= e($baris['nomorInduk']) ?> &middot; <?= e($baris['statusCivitas']) ?></small></td>
                        <td><?= e(tanggal_id($baris['tanggalKunjungan'])) ?><br><span class="lencana lencana--abu"><?= e($baris['kategoriSesi']) ?></span></td>
                        <td><span class="utama"><?= e(substr($baris['jamMasuk'], 0, 5)) ?></span></td>
                        <td><?= e($baris['namaStaff']) ?></td>
                        <td><?= e($baris['metodePembayaran']) ?><br><small><?= e(rupiah($baris['nominal'])) ?></small></td>
                        <td class="kanan">
                            <div class="aksi">
                                <a class="tombol tombol--kecil tombol--garis"
                                   href="kunjungan.php?ubah=<?= e($baris['idPengunjung']) ?>&amp;tgl=<?= e($baris['tanggalKunjungan']) ?>#ubah">Ubah</a>
                                <a class="tombol tombol--kecil tombol--bahaya"
                                   href="kunjungan.php?hapus=<?= e($baris['idPengunjung']) ?>&amp;tgl=<?= e($baris['tanggalKunjungan']) ?>"
                                   data-konfirmasi="Hapus kunjungan <?= e($baris['nama']) ?>? Data pembayarannya juga ikut terhapus."
                                   data-konfirmasi-ok="Ya, Hapus">Hapus</a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php

$jamAwalSesi = [];
foreach ($SESI_JAM as $kode => $rentang) {
    $jamAwalSesi[$kode] = $rentang[0];
}
?>
<script>
(function () {
    var jamAwal = <?= json_encode($jamAwalSesi) ?>;
    function ikat(selectId, inputId) {
        var sel = document.getElementById(selectId);
        var jam = document.getElementById(inputId);
        if (!sel || !jam) return;
        sel.addEventListener('change', function () {
            if (jamAwal[sel.value]) jam.value = jamAwal[sel.value];
        });
    }
    ikat('kategoriSesi', 'jamMasuk');       // form tambah
    ikat('ubahSesi', 'ubahJamMasuk');       // form ubah
})();
</script>

<?php kaki(); ?>
