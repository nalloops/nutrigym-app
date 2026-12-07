<?php


require __DIR__ . '/fungsi.php';

$tendik = pg_fetch_assoc(jalankan(
    $conn,
    'SELECT t."idTendik", c."nama" FROM "Tendik" t JOIN "Civitas_IPB" c ON c."idCivitas" = t."idCivitas" ORDER BY c."nama" LIMIT 1'
));

$galat    = '';
$aksi     = $_POST['aksi'] ?? '';
$modeUbah = false;
$modeUbahRawat = false;
$rawatUbah = [
    'idStaff'          => '',
    'idAlat'           => '',
    'tanggalPerawatan' => '',
    'catatanKondisi'   => '',
    'namaStaff'        => '',
    'namaAlat'         => '',
];
$isi      = [
    'idAlat'               => '',
    'namaAlat'             => $_POST['namaAlat'] ?? '',
    'jumlah'               => $_POST['jumlah'] ?? 1,
    'jumlahRusak'          => $_POST['jumlahRusak'] ?? 0,
    'jumlahPerluPerawatan' => $_POST['jumlahPerluPerawatan'] ?? 0,
    'idTendik'             => $tendik['idTendik'] ?? '',
];

if ($aksi === 'tambah' || $aksi === 'ubah') {
    $idAlat   = (int) ($_POST['id'] ?? 0);
    $namaAlat = normalisasi_nama_alat($_POST['namaAlat'] ?? '');
    $jumlah   = (int) ($_POST['jumlah'] ?? 0);
    $rusak    = (int) ($_POST['jumlahRusak'] ?? 0);
    $perlu    = (int) ($_POST['jumlahPerluPerawatan'] ?? 0);
    $idTendik = (int) ($tendik['idTendik'] ?? 0);

    if (($aksi === 'ubah' && $idAlat < 1) || $namaAlat === '') {
        $galat = 'Nama alat wajib diisi.';
    } elseif (mb_strlen($namaAlat) > 60) {
        $galat = 'Nama alat maksimal 60 karakter.';
    } elseif ($jumlah < 0 || $rusak < 0 || $perlu < 0) {
        $galat = 'Jumlah tidak boleh negatif.';
    } elseif ($rusak + $perlu > $jumlah) {
        $galat = 'Jumlah rusak + perlu perawatan tidak boleh melebihi total unit.';
    } elseif ($idTendik < 1) {
        $galat = 'Data Tendik belum tersedia.';
    } elseif ($aksi === 'tambah') {
        
        pg_query($conn, 'BEGIN');
        $alatAda = pg_fetch_assoc(pg_query_params(
            $conn,
            "SELECT \"idAlat\", \"jumlah\"
               FROM \"Peralatan_Gym\"
              WHERE lower(regexp_replace(btrim(\"namaAlat\"), '\\s+', ' ', 'g'))
                  = lower(regexp_replace(btrim($1), '\\s+', ' ', 'g'))
              FOR UPDATE",
            [$namaAlat]
        ));

        if ($alatAda) {
            $ok = pg_query_params(
                $conn,
                'UPDATE "Peralatan_Gym"
                    SET "jumlah"               = "jumlah" + $2,
                        "jumlahRusak"          = "jumlahRusak" + $3,
                        "jumlahPerluPerawatan" = "jumlahPerluPerawatan" + $4,
                        "idTendik"             = $5
                  WHERE "idAlat" = $1',
                [$alatAda['idAlat'], $jumlah, $rusak, $perlu, $idTendik]
            );
            if ($ok === false) {
                pg_query($conn, 'ROLLBACK');
                $galat = 'Gagal menambah stok peralatan.';
            } else {
                pg_query($conn, 'COMMIT');
                alihkan(
                    'peralatan.php',
                    'Stok ' . $namaAlat . ' ditambah ' . $jumlah . ' unit (total ' . ((int) $alatAda['jumlah'] + $jumlah) . ' unit).'
                );
            }
        } else {
            $ok = pg_query_params(
                $conn,
                'INSERT INTO "Peralatan_Gym" ("namaAlat", "jumlah", "jumlahRusak", "jumlahPerluPerawatan", "idTendik") VALUES ($1, $2, $3, $4, $5)',
                [$namaAlat, $jumlah, $rusak, $perlu, $idTendik]
            );
            if ($ok === false) {
                pg_query($conn, 'ROLLBACK');
                $galat = 'Gagal menambah peralatan. Nama alat mungkin sudah dipakai.';
            } else {
                pg_query($conn, 'COMMIT');
                alihkan('peralatan.php', 'Peralatan berhasil ditambahkan.');
            }
        }
    } else {
        
        $bentrok = pg_fetch_assoc(pg_query_params(
            $conn,
            "SELECT \"idAlat\" FROM \"Peralatan_Gym\"
              WHERE lower(regexp_replace(btrim(\"namaAlat\"), '\\s+', ' ', 'g'))
                  = lower(regexp_replace(btrim($1), '\\s+', ' ', 'g'))
                AND \"idAlat\" <> $2",
            [$namaAlat, $idAlat]
        ));
        if ($bentrok) {
            $galat = 'Nama alat itu sudah dipakai baris lain. Pilih nama berbeda, atau tambahkan lewat form Tambah agar jumlahnya digabung.';
        } else {
            $ok = pg_query_params(
                $conn,
                'UPDATE "Peralatan_Gym" SET "namaAlat" = $2, "jumlah" = $3, "jumlahRusak" = $4, "jumlahPerluPerawatan" = $5, "idTendik" = $6 WHERE "idAlat" = $1',
                [$idAlat, $namaAlat, $jumlah, $rusak, $perlu, $idTendik]
            );
            if ($ok === false) {
                $galat = 'Gagal mengubah data peralatan.';
            } else {
                alihkan('peralatan.php', 'Data peralatan berhasil diubah.');
            }
        }
    }
}

if ($aksi === 'rawat') {
    $idAlat  = (int) ($_POST['idAlatRawat'] ?? 0);
    $idStaff = (int) ($_POST['idStaff'] ?? 0);
    $tanggal = $_POST['tanggalPerawatan'] ?? '';
    $catatan = trim($_POST['catatanKondisi'] ?? '');

    if ($idAlat < 1 || $idStaff < 1 || $tanggal === '' || $catatan === '') {
        $galat = 'Alat, petugas, tanggal, dan catatan perawatan wajib diisi.';
    } else {
        $ok = pg_query_params(
            $conn,
            'INSERT INTO "Merawat_Memantau" ("idStaff", "idAlat", "tanggalPerawatan", "catatanKondisi") VALUES ($1, $2, $3, $4)',
            [$idStaff, $idAlat, $tanggal, $catatan]
        );
        if ($ok === false) {
            $galat = 'Gagal menyimpan perawatan. Kombinasi alat, petugas, dan tanggal itu mungkin sudah tercatat.';
        } else {
            alihkan('peralatan.php', 'Riwayat perawatan berhasil dicatat.');
        }
    }
}

if ($aksi === 'ubah_rawat') {
    $idAlat  = (int) ($_POST['idAlatRawat'] ?? 0);
    $idStaff = (int) ($_POST['idStaffRawat'] ?? 0);
    $tanggal = $_POST['tanggalPerawatan'] ?? '';
    $catatan = trim($_POST['catatanKondisi'] ?? '');

    if ($idAlat < 1 || $idStaff < 1 || $tanggal === '' || $catatan === '') {
        $galat = 'Catatan perawatan wajib diisi.';
    } elseif (mb_strlen($catatan) > 255) {
        $galat = 'Catatan perawatan maksimal 255 karakter.';
    } else {
        $hasil = jalankan(
            $conn,
            'UPDATE "Merawat_Memantau"
                SET "catatanKondisi" = $4
              WHERE "idStaff" = $1 AND "idAlat" = $2 AND "tanggalPerawatan" = $3',
            [$idStaff, $idAlat, $tanggal, $catatan]
        );
        if (pg_affected_rows($hasil) === 0) {
            $galat = 'Catatan perawatan tidak ditemukan. Mungkin sudah dihapus.';
        } else {
            alihkan('peralatan.php', 'Catatan perawatan berhasil diubah.');
        }
    }
}

if (isset($_GET['hapus_rawat'])) {
    jalankan(
        $conn,
        'DELETE FROM "Merawat_Memantau" WHERE "idStaff" = $1 AND "idAlat" = $2 AND "tanggalPerawatan" = $3',
        [(int) ($_GET['staff'] ?? 0), (int) ($_GET['alat'] ?? 0), $_GET['tgl'] ?? '']
    );
    alihkan('peralatan.php', 'Catatan perawatan dihapus.');
}

if (isset($_GET['hapus'])) {
    $id = (int) $_GET['hapus'];
    $adaRawat = (int) pg_fetch_result(jalankan(
        $conn, 'SELECT COUNT(*) FROM "Merawat_Memantau" WHERE "idAlat" = $1', [$id]
    ), 0, 0);
    if ($adaRawat > 0) {
        alihkan('peralatan.php', '', 'Peralatan tidak bisa dihapus karena masih punya riwayat perawatan.');
    }
    jalankan($conn, 'DELETE FROM "Peralatan_Gym" WHERE "idAlat" = $1', [$id]);
    alihkan('peralatan.php', 'Peralatan dihapus.');
}

if (isset($_GET['edit'])) {
    $dataUbah = pg_fetch_assoc(jalankan(
        $conn,
        'SELECT "idAlat", "namaAlat", "jumlah", "jumlahRusak", "jumlahPerluPerawatan", "idTendik" FROM "Peralatan_Gym" WHERE "idAlat" = $1',
        [(int) $_GET['edit']]
    ));
    if ($dataUbah) {
        $isi      = $dataUbah;
        $modeUbah = true;
    }
} elseif ($aksi === 'ubah' && $galat !== '') {
    $isi['idAlat'] = (int) ($_POST['id'] ?? 0);
    $modeUbah      = true;
}

$staffList = ambil_staff($conn);

$kunciRawat = null;
if (isset($_GET['ubah_rawat'])) {
    $kunciRawat = [
        (int) ($_GET['staff'] ?? 0),
        (int) ($_GET['alat'] ?? 0),
        $_GET['tgl'] ?? '',
    ];
} elseif ($aksi === 'ubah_rawat' && $galat !== '') {
    $kunciRawat = [
        (int) ($_POST['idStaffRawat'] ?? 0),
        (int) ($_POST['idAlatRawat'] ?? 0),
        $_POST['tanggalPerawatan'] ?? '',
    ];
}
if ($kunciRawat !== null) {
    $dataRawat = pg_fetch_assoc(jalankan(
        $conn,
        'SELECT "idStaff", "idAlat", "tanggalPerawatan", "catatanKondisi", "namaStaff", "namaAlat"
           FROM v_perawatan
          WHERE "idStaff" = $1 AND "idAlat" = $2 AND "tanggalPerawatan" = $3',
        $kunciRawat
    ));
    if ($dataRawat) {
        if ($aksi === 'ubah_rawat') {
            $dataRawat['catatanKondisi'] = trim($_POST['catatanKondisi'] ?? '');
        }
        $rawatUbah     = $dataRawat;
        $modeUbahRawat = true;
    } elseif ($galat === '') {
        $galat = 'Catatan perawatan tidak ditemukan. Mungkin sudah dihapus.';
    }
}

$cari          = trim($_GET['q'] ?? '');
$filterKondisi = trim($_GET['kondisi'] ?? '');
if (!in_array($filterKondisi, $KONDISI_ALAT, true)) {
    $filterKondisi = '';
}

$semuaAlat = ambil_semua(jalankan(
    $conn,
    'SELECT "idAlat", "namaAlat", "jumlah", "jumlahBaik", "jumlahRusak", "jumlahPerluPerawatan", "namaTendik", "jumlahPerawatan", "perawatanTerakhir"
       FROM v_peralatan ORDER BY "namaAlat"'
));
$kolomKondisi = ['Baik' => 'jumlahBaik', 'Perlu Perawatan' => 'jumlahPerluPerawatan', 'Rusak' => 'jumlahRusak'];
$hitungKondisi = ['Semua' => count($semuaAlat)] + array_fill_keys($KONDISI_ALAT, 0);
foreach ($semuaAlat as $a) {
    foreach ($kolomKondisi as $label => $kolom) {
        if ((int) $a[$kolom] > 0) {
            $hitungKondisi[$label]++;
        }
    }
}

$sqlDaftar = 'SELECT "idAlat", "namaAlat", "jumlah", "jumlahBaik", "jumlahRusak", "jumlahPerluPerawatan", "namaTendik", "jumlahPerawatan", "perawatanTerakhir"
                FROM v_peralatan'
           . ($cari !== '' ? ' WHERE "namaAlat" ILIKE $1' : '')
           . ' ORDER BY "namaAlat"';
$daftar = ambil_semua(jalankan($conn, $sqlDaftar, $cari !== '' ? [pola_ilike($cari)] : []));

$kolomFilter = $kolomKondisi[$filterKondisi] ?? null;
if ($kolomFilter !== null) {
    $daftar = array_values(array_filter($daftar, static function ($a) use ($kolomFilter) {
        return (int) $a[$kolomFilter] > 0;
    }));
}

$cariRawat = trim($_GET['qrawat'] ?? '');
$sqlRawat  = 'SELECT "idStaff", "idAlat", "tanggalPerawatan", "catatanKondisi", "namaStaff", "nipStaff", "namaAlat"
                FROM v_perawatan'
           . ($cariRawat !== '' ? ' WHERE "namaAlat" ILIKE $1' : '')
           . ' ORDER BY "tanggalPerawatan" DESC, "namaAlat" LIMIT 100';
$daftarRawat = ambil_semua(jalankan(
    $conn,
    $sqlRawat,
    $cariRawat !== '' ? [pola_ilike($cariRawat)] : []
));

$paramAlat = [];
if ($cari !== '') {
    $paramAlat['q'] = $cari;
}
if ($filterKondisi !== '') {
    $paramAlat['kondisi'] = $filterKondisi;
}
$linkSemuaAlat = 'peralatan.php' . ($paramAlat || $cariRawat !== ''
    ? '?' . http_build_query($paramAlat + ($cariRawat !== '' ? ['qrawat' => $cariRawat] : []))
    : '');
$linkResetRawat = 'peralatan.php' . ($paramAlat ? '?' . http_build_query($paramAlat) : '');
$linkResetAlat  = 'peralatan.php' . ($cariRawat !== '' ? '?qrawat=' . urlencode($cariRawat) : '');
$linkBatalRawat = 'peralatan.php' . ($cariRawat !== '' ? '?qrawat=' . urlencode($cariRawat) : '');

kepala('Data Peralatan');
pesan();
if ($galat !== '') {
    echo '<div class="pesan galat">' . e($galat) . '</div>';
}
?>

<?php if ($modeUbah): ?>
<div class="kartu kartu--ubah" id="ubah">
    <h2>Ubah Peralatan</h2>
<?php else: ?>
<div class="kartu" id="ubah">
    <h2>Tambah Peralatan Baru</h2>
<?php endif; ?>
    <form method="post">
        <input type="hidden" name="aksi" value="<?= $modeUbah ? 'ubah' : 'tambah' ?>">
        <?php if ($modeUbah): ?><input type="hidden" name="id" value="<?= e($isi['idAlat']) ?>"><?php endif; ?>
        <div class="baris">
            <div class="lebar-2">
                <label for="namaAlat">Nama Alat</label>
                <input class="isian" type="text" id="namaAlat" name="namaAlat" required value="<?= e($isi['namaAlat']) ?>">
                <?php if (!$modeUbah): ?>
                    <p class="keterangan" style="margin:.35rem 0 0">Nama yang sama (tanpa peduli kapital/spasi) akan menambah jumlah unit, bukan membuat baris baru.</p>
                <?php endif; ?>
            </div>
            <div>
                <label for="jumlah">Jumlah Unit</label>
                <input class="isian" type="number" id="jumlah" name="jumlah" min="0" required value="<?= e($isi['jumlah']) ?>">
            </div>
            <div>
                <label for="jumlahRusak">Rusak</label>
                <input class="isian" type="number" id="jumlahRusak" name="jumlahRusak" min="0" value="<?= e($isi['jumlahRusak']) ?>">
            </div>
            <div>
                <label for="jumlahPerluPerawatan">Perlu Perawatan</label>
                <input class="isian" type="number" id="jumlahPerluPerawatan" name="jumlahPerluPerawatan" min="0" value="<?= e($isi['jumlahPerluPerawatan']) ?>">
            </div>
            <div>
                <label>Penanggung Jawab (Tendik)</label>
                <?php if ($tendik): ?>
                    <input type="hidden" name="idTendik" value="<?= e($tendik['idTendik']) ?>">
                    <p class="utama" style="margin:.35rem 0"><?= e($tendik['nama']) ?></p>
                <?php else: ?>
                    <p class="keterangan" style="margin:.35rem 0">Belum ada data Tendik.</p>
                <?php endif; ?>
            </div>
        </div>
        <div class="aksi-form">
            <button class="tombol" type="submit"><?= $modeUbah ? 'Simpan Perubahan' : 'Tambah' ?></button>
            <?php if ($modeUbah): ?><a class="tombol tombol--garis" href="peralatan.php">Batal</a><?php endif; ?>
        </div>
    </form>
</div>

<div class="kartu">
    <h2>Daftar Peralatan</h2>
    <div class="chip-filter">
        <a class="chip<?= $filterKondisi === '' ? ' chip--aktif' : '' ?>" href="<?= e($linkSemuaAlat) ?>">
            Semua <span class="chip__angka"><?= e($hitungKondisi['Semua']) ?></span>
        </a>
        <?php foreach ($KONDISI_ALAT as $k): $qs = ['kondisi' => $k] + $paramAlat; if ($cariRawat !== '') { $qs['qrawat'] = $cariRawat; } ?>
            <a class="chip<?= $filterKondisi === $k ? ' chip--aktif' : '' ?>" href="peralatan.php?<?= e(http_build_query($qs)) ?>">
                <?= e($k) ?> <span class="chip__angka"><?= e($hitungKondisi[$k] ?? 0) ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <form method="get" class="cari">
        <?php if ($filterKondisi !== ''): ?><input type="hidden" name="kondisi" value="<?= e($filterKondisi) ?>"><?php endif; ?>
        <?php if ($cariRawat !== ''): ?><input type="hidden" name="qrawat" value="<?= e($cariRawat) ?>"><?php endif; ?>
        <input class="isian" type="text" name="q" placeholder="Cari nama alat..." value="<?= e($cari) ?>">
        <button class="tombol" type="submit">Cari</button>
        <?php if ($cari !== '' || $filterKondisi !== ''): ?><a class="tombol tombol--garis" href="<?= e($linkResetAlat) ?>">Reset</a><?php endif; ?>
    </form>

    <?php if (!$daftar): ?>
        <p class="kosong">Belum ada data peralatan<?= $cari !== '' ? ' yang cocok dengan pencarian' : '' ?>.</p>
    <?php else: ?>
        <div class="tabel-bungkus">
        <table>
            <thead>
                <tr><th>Nama Alat</th><th>Jumlah</th><th>Kondisi</th><th>Penanggung Jawab</th><th>Perawatan Terakhir</th><th class="kanan">Aksi</th></tr>
            </thead>
            <tbody>
            <?php foreach ($daftar as $baris): ?>
                <tr>
                    <td class="utama"><?= e($baris['namaAlat']) ?></td>
                    <td><?= e($baris['jumlah']) ?></td>
                    <td>
                        <span class="kondisi-sel">
                        <?php if ((int) $baris['jumlahBaik'] > 0): ?>
                            <span class="lencana lencana--hijau"><?= e($baris['jumlahBaik']) ?> Baik</span>
                        <?php endif; ?>
                        <?php if ((int) $baris['jumlahPerluPerawatan'] > 0): ?>
                            <span class="lencana lencana--kuning"><?= e($baris['jumlahPerluPerawatan']) ?> Perlu Perawatan</span>
                        <?php endif; ?>
                        <?php if ((int) $baris['jumlahRusak'] > 0): ?>
                            <span class="lencana lencana--merah"><?= e($baris['jumlahRusak']) ?> Rusak</span>
                        <?php endif; ?>
                        <?php if ((int) $baris['jumlah'] === 0): ?>&mdash;<?php endif; ?>
                        </span>
                    </td>
                    <td><?= e($baris['namaTendik'] ?: '-') ?></td>
                    <td>
                        <?php if ($baris['perawatanTerakhir']): ?>
                            <?= e(tanggal_id($baris['perawatanTerakhir'])) ?><br><small><?= e($baris['jumlahPerawatan']) ?> catatan</small>
                        <?php else: ?>&mdash;<?php endif; ?>
                    </td>
                    <td class="kanan">
                        <div class="aksi">
                            <a class="tombol tombol--kecil tombol--garis" href="peralatan.php?edit=<?= e($baris['idAlat']) ?>#ubah">Ubah</a>
                            <a class="tombol tombol--kecil tombol--bahaya" href="peralatan.php?hapus=<?= e($baris['idAlat']) ?>"
                               data-konfirmasi="Hapus peralatan <?= e($baris['namaAlat']) ?>?" data-konfirmasi-ok="Ya, Hapus">Hapus</a>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>
</div>

<div class="kartu<?= $modeUbahRawat ? ' kartu--ubah' : '' ?>" id="rawat">
<?php if ($modeUbahRawat): ?>
    <h2>Ubah Catatan Perawatan</h2>
    <form method="post">
        <input type="hidden" name="aksi" value="ubah_rawat">
        <input type="hidden" name="idAlatRawat" value="<?= e($rawatUbah['idAlat']) ?>">
        <input type="hidden" name="idStaffRawat" value="<?= e($rawatUbah['idStaff']) ?>">
        <input type="hidden" name="tanggalPerawatan" value="<?= e($rawatUbah['tanggalPerawatan']) ?>">
        <div class="baris">
            <div class="lebar-2">
                <label>Alat</label>
                <input class="isian" type="text" value="<?= e($rawatUbah['namaAlat']) ?>" readonly>
            </div>
            <div>
                <label>Petugas</label>
                <input class="isian" type="text" value="<?= e($rawatUbah['namaStaff']) ?>" readonly>
            </div>
            <div>
                <label>Tanggal</label>
                <input class="isian" type="text" value="<?= e(tanggal_id($rawatUbah['tanggalPerawatan'])) ?>" readonly>
            </div>
            <div class="lebar-2">
                <label for="catatanKondisi">Catatan Kondisi</label>
                <input class="isian" type="text" id="catatanKondisi" name="catatanKondisi" required maxlength="255"
                       value="<?= e($rawatUbah['catatanKondisi']) ?>"
                       placeholder="contoh: sabuk treadmill dikencangkan">
                <p class="keterangan" style="margin:.35rem 0 0">Hanya catatan yang diubah; alat, petugas, dan tanggal tetap.</p>
            </div>
        </div>
        <div class="aksi-form">
            <button class="tombol" type="submit">Simpan Perubahan</button>
            <a class="tombol tombol--garis" href="<?= e($linkBatalRawat) ?>">Batal</a>
        </div>
    </form>
<?php else: ?>
    <h2>Catat Perawatan Alat</h2>
    <?php if (!$semuaAlat || !$staffList): ?>
        <p class="kosong">Tambahkan data peralatan dan staf terlebih dahulu.</p>
    <?php else: ?>
        <form method="post">
            <input type="hidden" name="aksi" value="rawat">
            <div class="baris">
                <div class="lebar-2">
                    <label for="idAlatRawat">Alat</label>
                    <select class="isian" id="idAlatRawat" name="idAlatRawat" required>
                        <option value="">-- pilih alat --</option>
                        <?php foreach ($semuaAlat as $a): ?><option value="<?= e($a['idAlat']) ?>"><?= e($a['namaAlat']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="idStaff">Petugas</label>
                    <select class="isian" id="idStaff" name="idStaff" required>
                        <option value="">-- pilih petugas --</option>
                        <?php foreach ($staffList as $s): ?><option value="<?= e($s['idStaff']) ?>"><?= e($s['nama']) ?> &middot; <?= e($s['jabatan']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="tanggalPerawatan">Tanggal</label>
                    <input class="isian" type="date" id="tanggalPerawatan" name="tanggalPerawatan" required value="<?= e(date('Y-m-d')) ?>">
                </div>
                <div class="lebar-2">
                    <label for="catatanKondisi">Catatan Kondisi</label>
                    <input class="isian" type="text" id="catatanKondisi" name="catatanKondisi" required maxlength="255" placeholder="contoh: sabuk treadmill dikencangkan">
                </div>
            </div>
            <div class="aksi-form"><button class="tombol" type="submit">Simpan Perawatan</button></div>
        </form>
    <?php endif; ?>
<?php endif; ?>
</div>

<div class="kartu">
    <h2>Riwayat Perawatan</h2>
    <form method="get" class="cari">
        <?php if ($cari !== ''): ?><input type="hidden" name="q" value="<?= e($cari) ?>"><?php endif; ?>
        <?php if ($filterKondisi !== ''): ?><input type="hidden" name="kondisi" value="<?= e($filterKondisi) ?>"><?php endif; ?>
        <input class="isian" type="text" name="qrawat" placeholder="Cari nama alat pada riwayat perawatan..." value="<?= e($cariRawat) ?>">
        <button class="tombol" type="submit">Cari</button>
        <?php if ($cariRawat !== ''): ?><a class="tombol tombol--garis" href="<?= e($linkResetRawat) ?>">Reset</a><?php endif; ?>
    </form>

    <?php if (!$daftarRawat): ?>
        <p class="kosong">Belum ada catatan perawatan<?= $cariRawat !== '' ? ' yang cocok dengan pencarian' : '' ?>.</p>
    <?php else: ?>
        <div class="tabel-bungkus">
        <table>
            <thead><tr><th>Tanggal</th><th>Alat</th><th>Petugas</th><th>Catatan</th><th class="kanan">Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($daftarRawat as $r): ?>
                <?php
                $paramUbahRawat = [
                    'ubah_rawat' => 1,
                    'staff'      => $r['idStaff'],
                    'alat'       => $r['idAlat'],
                    'tgl'        => $r['tanggalPerawatan'],
                ];
                if ($cariRawat !== '') {
                    $paramUbahRawat['qrawat'] = $cariRawat;
                }
                $linkUbahRawat = 'peralatan.php?' . http_build_query($paramUbahRawat);
                ?>
                <tr>
                    <td><?= e(tanggal_id($r['tanggalPerawatan'])) ?></td>
                    <td class="utama"><?= e($r['namaAlat']) ?></td>
                    <td><?= e($r['namaStaff']) ?><br><small><?= e($r['nipStaff']) ?></small></td>
                    <td><?= e($r['catatanKondisi']) ?></td>
                    <td class="kanan">
                        <a class="tombol tombol--kecil tombol--garis" href="<?= e($linkUbahRawat) ?>#rawat">Ubah</a>
                        <a class="tombol tombol--kecil tombol--bahaya"
                           href="peralatan.php?hapus_rawat=1&amp;staff=<?= e($r['idStaff']) ?>&amp;alat=<?= e($r['idAlat']) ?>&amp;tgl=<?= e($r['tanggalPerawatan']) ?>"
                           data-konfirmasi="Hapus catatan perawatan <?= e($r['namaAlat']) ?>?" data-konfirmasi-ok="Ya, Hapus">Hapus</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>
</div>

<?php kaki(); ?>
