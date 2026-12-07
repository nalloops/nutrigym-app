<?php


require __DIR__ . '/fungsi.php';

$galat = '';
$aksi  = $_POST['aksi'] ?? '';

$HARI_KERJA = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];

function kembali_jadwal($pesan)
{
    return 'jadwal.php?pesan=' . urlencode($pesan);
}

if ($aksi === 'tambah') {
    $idStaff   = (int) ($_POST['idStaff'] ?? 0);
    $hari      = trim($_POST['hariPiket'] ?? '');
    $sesi      = $_POST['shiftJam'] ?? '';
    $status    = $_POST['statusKehadiran'] ?? 'Terjadwal';
    $pengganti = (int) ($_POST['idStaffPengganti'] ?? 0);
    $pengganti = $pengganti > 0 ? $pengganti : null;

    if ($idStaff < 1 || $hari === '') {
        $galat = 'Petugas dan hari wajib diisi.';
    } elseif (!in_array($hari, $HARI_KERJA, true)) {
        $galat = 'Hari piket hanya Senin–Jumat.';
    } elseif (!array_key_exists($sesi, $SHIFT_PIKET)) {
        $galat = 'Sesi tidak valid.';
    } elseif (!in_array($status, $STATUS_HADIR, true)) {
        $galat = 'Status kehadiran tidak valid.';
    } elseif ($status === 'Digantikan' && $pengganti === null) {
        $galat = 'Status Digantikan wajib memilih staf pengganti.';
    } elseif ($pengganti !== null && $pengganti === $idStaff) {
        $galat = 'Staf tidak boleh menggantikan dirinya sendiri.';
    } else {
        if ($status !== 'Digantikan') {
            $pengganti = null;
        }

        $hasil = pg_query_params(
            $conn,
            'INSERT INTO "Jadwal_Piket"
                 ("idStaff", "hariPiket", "idStaffPengganti", "shiftJam", "statusKehadiran")
             VALUES ($1, $2, $3, $4, $5)',
            [$idStaff, $hari, $pengganti, $sesi, $status]
        );

        if ($hasil === false) {
            $galat = 'Gagal menyimpan. Staf ini mungkin sudah punya jadwal pada hari tersebut.';
        } else {
            header('Location: ' . kembali_jadwal('Jadwal berhasil ditambahkan.'));
            exit;
        }
    }
}

if ($aksi === 'ubah') {
    $idStaff   = (int) ($_POST['idStaff'] ?? 0);
    $hari      = trim($_POST['hariPiket'] ?? '');
    $sesi      = $_POST['shiftJam'] ?? '';
    $status    = $_POST['statusKehadiran'] ?? 'Terjadwal';
    $pengganti = (int) ($_POST['idStaffPengganti'] ?? 0);
    $pengganti = $pengganti > 0 ? $pengganti : null;

    if ($idStaff < 1 || $hari === '') {
        $galat = 'Data jadwal tidak lengkap.';
    } elseif (!in_array($hari, $HARI_KERJA, true)) {
        $galat = 'Hari piket hanya Senin–Jumat.';
    } elseif (!array_key_exists($sesi, $SHIFT_PIKET)) {
        $galat = 'Sesi tidak valid.';
    } elseif (!in_array($status, $STATUS_HADIR, true)) {
        $galat = 'Status kehadiran tidak valid.';
    } elseif ($status === 'Digantikan' && $pengganti === null) {
        $galat = 'Status Digantikan wajib memilih staf pengganti.';
    } elseif ($pengganti !== null && $pengganti === $idStaff) {
        $galat = 'Staf tidak boleh menggantikan dirinya sendiri.';
    } else {
        if ($status !== 'Digantikan') {
            $pengganti = null;
        }

        jalankan(
            $conn,
            'UPDATE "Jadwal_Piket"
                SET "idStaffPengganti" = $3, "shiftJam" = $4, "statusKehadiran" = $5
              WHERE "idStaff" = $1 AND "hariPiket" = $2',
            [$idStaff, $hari, $pengganti, $sesi, $status]
        );
        header('Location: ' . kembali_jadwal('Jadwal berhasil diubah.'));
        exit;
    }
}

if ($aksi === 'status') {
    $idStaff = (int) ($_POST['idStaff'] ?? 0);
    $hari    = trim($_POST['hariPiket'] ?? '');
    $status  = $_POST['statusKehadiran'] ?? '';

    $jadwal = pg_fetch_assoc(jalankan(
        $conn,
        'SELECT "idStaffPengganti" FROM "Jadwal_Piket"
          WHERE "idStaff" = $1 AND "hariPiket" = $2',
        [$idStaff, $hari]
    ));

    if (!in_array($status, $STATUS_HADIR, true)) {
        $galat = 'Status kehadiran tidak valid.';
    } elseif (!$jadwal) {
        $galat = 'Jadwal tidak ditemukan.';
    } elseif ($status === 'Digantikan' && $jadwal['idStaffPengganti'] === null) {
        $galat = 'Status Digantikan butuh staf pengganti. Gunakan tombol Ubah untuk memilih pengganti.';
    } else {
        jalankan(
            $conn,
            'UPDATE "Jadwal_Piket" SET "statusKehadiran" = $3
              WHERE "idStaff" = $1 AND "hariPiket" = $2',
            [$idStaff, $hari, $status]
        );
        header('Location: ' . kembali_jadwal('Status kehadiran diperbarui.'));
        exit;
    }
}

if (isset($_GET['hapus'])) {
    $hari = trim($_GET['hari'] ?? '');
    jalankan(
        $conn,
        'DELETE FROM "Jadwal_Piket" WHERE "idStaff" = $1 AND "hariPiket" = $2',
        [(int) $_GET['hapus'], $hari]
    );
    header('Location: ' . kembali_jadwal('Jadwal dihapus.'));
    exit;
}

$staffList = ambil_semua(jalankan(
    $conn,
    'SELECT s."idStaff", c."nama", s."jabatan"
       FROM "Staff_NutriGym" s
       JOIN "Civitas_IPB" c ON c."idCivitas" = s."idCivitas"
      ORDER BY c."nama"'
));

$dataUbah = null;
if (isset($_GET['edit'])) {
    $dataUbah = pg_fetch_assoc(jalankan(
        $conn,
        'SELECT "idStaff", "hariPiket", "idStaffPengganti", "shiftJam", "statusKehadiran"
           FROM "Jadwal_Piket"
          WHERE "idStaff" = $1 AND "hariPiket" = $2',
        [(int) $_GET['edit'], $_GET['hari'] ?? '']
    ));
}

$isi = [
    'idStaff'          => $dataUbah['idStaff'] ?? ($_POST['idStaff'] ?? ''),
    'hariPiket'        => $dataUbah['hariPiket'] ?? ($_POST['hariPiket'] ?? $HARI_KERJA[0]),
    'idStaffPengganti' => $dataUbah['idStaffPengganti'] ?? ($_POST['idStaffPengganti'] ?? ''),
    'shiftJam'         => $dataUbah['shiftJam'] ?? ($_POST['shiftJam'] ?? 'Sesi 1'),
    'statusKehadiran'  => $dataUbah['statusKehadiran'] ?? ($_POST['statusKehadiran'] ?? 'Terjadwal'),
];

if (!in_array($isi['statusKehadiran'], $STATUS_HADIR, true)) {
    $isi['statusKehadiran'] = 'Terjadwal';
}
$perluPengganti = $isi['statusKehadiran'] === 'Digantikan';

if ($dataUbah) {
    foreach ($staffList as $s) {
        if ((int) $s['idStaff'] === (int) $isi['idStaff']) {
            $isi['namaStaff'] = $s['nama'];
        }
    }
}

$semuaJadwal = ambil_semua(jalankan(
    $conn,
    'SELECT "idStaff", "hariPiket", "idStaffPengganti", "shiftJam", "statusKehadiran",
            "namaStaff", "nipStaff", "namaPengganti"
       FROM v_jadwal_piket
      ORDER BY "shiftJam", "namaStaff"'
));

$perHariSesi = [];
foreach ($semuaJadwal as $baris) {
    $perHariSesi[$baris['hariPiket']][$baris['shiftJam']][] = $baris;
}

kepala(
    'Jadwal Piket'
);
pesan();

if ($galat !== '') {
    echo '<div class="pesan galat">' . e($galat) . '</div>';
}
?>

<div class="kartu<?= $dataUbah ? ' kartu--ubah' : '' ?>" id="ubah">
    <h2><?= $dataUbah ? 'Ubah Jadwal' : 'Tambah Jadwal' ?></h2>
    <?php if (!$staffList): ?>
        <p class="kosong">Tambahkan data staf terlebih dahulu.</p>
    <?php else: ?>
        <form method="post">
            <input type="hidden" name="aksi" value="<?= $dataUbah ? 'ubah' : 'tambah' ?>">

            <div class="baris">
                <?php if ($dataUbah): ?>
                    <input type="hidden" name="idStaff" value="<?= e($isi['idStaff']) ?>">
                    <input type="hidden" name="hariPiket" value="<?= e($isi['hariPiket']) ?>">
                    <div class="lebar-2">
                        <label>Petugas &amp; Hari</label>
                        <p class="utama" style="margin:.35rem 0">
                            <?= e($isi['namaStaff'] ?? '-') ?>
                            &middot; <?= e($isi['hariPiket']) ?>
                        </p>
                    </div>
                <?php else: ?>
                    <div class="lebar-2">
                        <label for="idStaff">Petugas</label>
                        <select class="isian" id="idStaff" name="idStaff" required>
                            <option value="">-- pilih petugas --</option>
                            <?php foreach ($staffList as $s): ?>
                                <option value="<?= e($s['idStaff']) ?>"
                                    <?= (string) $isi['idStaff'] === (string) $s['idStaff'] ? 'selected' : '' ?>>
                                    <?= e($s['nama']) ?> &middot; <?= e($s['jabatan']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="hariPiket">Hari</label>
                        <select class="isian" id="hariPiket" name="hariPiket" required>
                            <?php foreach ($HARI_KERJA as $namaHari): ?>
                                <option value="<?= e($namaHari) ?>"
                                    <?= (string) $isi['hariPiket'] === $namaHari ? 'selected' : '' ?>>
                                    <?= e($namaHari) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>

                <div>
                    <label for="shiftJam">Sesi</label>
                    <select class="isian" id="shiftJam" name="shiftJam" required>
                        <?php opsi($SHIFT_PIKET, $isi['shiftJam']); ?>
                    </select>
                </div>
                <div>
                    <label for="statusKehadiran">Status</label>
                    <select class="isian" id="statusKehadiran" name="statusKehadiran">
                        <?php opsi($STATUS_HADIR, $isi['statusKehadiran']); ?>
                    </select>
                </div>
                <div class="lebar-2" id="grupPengganti" <?= $perluPengganti ? '' : 'hidden' ?>>
                    <label for="idStaffPengganti">Staf Pengganti</label>
                    <select class="isian" id="idStaffPengganti" name="idStaffPengganti" <?= $perluPengganti ? '' : 'disabled' ?>>
                        <option value="">-- tidak ada --</option>
                        <?php foreach ($staffList as $s): ?>
                            <?php if ((int) $s['idStaff'] === (int) $isi['idStaff']) { continue; } ?>
                            <option value="<?= e($s['idStaff']) ?>"
                                <?= (string) $isi['idStaffPengganti'] === (string) $s['idStaff'] ? 'selected' : '' ?>>
                                <?= e($s['nama']) ?> &middot; <?= e($s['jabatan']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="keterangan" style="margin:.35rem 0 0">Hanya perlu diisi bila status <b>Digantikan</b>.</p>
                </div>
            </div>

            <div class="aksi-form">
                <button class="tombol" type="submit"><?= $dataUbah ? 'Simpan Perubahan' : 'Tambah Jadwal' ?></button>
                <?php if ($dataUbah): ?>
                    <a class="tombol tombol--garis" href="jadwal.php">Batal</a>
                <?php endif; ?>
            </div>
        </form>
    <?php endif; ?>
</div>

<div class="kartu">
    <h2>Pola Jadwal Mingguan</h2>

    <div class="daftar-minggu">
    <?php foreach ($HARI_KERJA as $namaHari): ?>
        <section class="hari-piket">
            <h3 class="hari-piket__judul"><?= e($namaHari) ?></h3>
            <ul class="baris-piket">
            <?php foreach ($SHIFT_PIKET as $kodeSesi => $labelSesi): ?>
                <?php $petugas = $perHariSesi[$namaHari][$kodeSesi] ?? []; ?>
                <?php if (!$petugas): ?>
                    <li class="baris-piket__kosong">
                        <span class="sesi-piket"><?= e($kodeSesi) ?></span>
                        <span class="kosong-sel">Belum ada petugas</span>
                    </li>
                <?php else: ?>
                    <?php foreach ($petugas as $p): ?>
                        <li class="baris-piket__isi<?= $p['statusKehadiran'] === 'Digantikan' ? ' baris-piket__isi--ganti' : '' ?>">
                            <span class="sesi-piket"><?= e($kodeSesi) ?></span>
                            <span class="petugas-piket">
                                <b><?= e($p['namaStaff']) ?></b>
                                <small><?= e($p['nipStaff']) ?></small>
                                <?php if (!empty($p['namaPengganti'])): ?>
                                    <small class="ganti-piket">digantikan <?= e($p['namaPengganti']) ?></small>
                                <?php endif; ?>
                            </span>
                            <form method="post" class="form-status">
                                <input type="hidden" name="aksi" value="status">
                                <input type="hidden" name="idStaff" value="<?= e($p['idStaff']) ?>">
                                <input type="hidden" name="hariPiket" value="<?= e($p['hariPiket']) ?>">
                                <select class="isian" name="statusKehadiran" onchange="this.form.submit()">
                                    <?php opsi($STATUS_HADIR, $p['statusKehadiran']); ?>
                                </select>
                            </form>
                            <span class="aksi">
                                <a class="tombol tombol--kecil tombol--garis"
                                   href="jadwal.php?edit=<?= e($p['idStaff']) ?>&amp;hari=<?= e($p['hariPiket']) ?>#ubah">Ubah</a>
                                <a class="tombol tombol--kecil tombol--bahaya"
                                   href="jadwal.php?hapus=<?= e($p['idStaff']) ?>&amp;hari=<?= e($p['hariPiket']) ?>"
                                   data-konfirmasi="Hapus jadwal piket <?= e($p['namaStaff']) ?> pada hari <?= e($p['hariPiket']) ?>?"
                                   data-konfirmasi-ok="Ya, Hapus">Hapus</a>
                            </span>
                        </li>
                    <?php endforeach; ?>
                <?php endif; ?>
            <?php endforeach; ?>
            </ul>
        </section>
    <?php endforeach; ?>
    </div>
</div>

<?php

?>
<script>
(function () {
    var status = document.getElementById('statusKehadiran');
    var grup = document.getElementById('grupPengganti');
    var pilih = document.getElementById('idStaffPengganti');
    if (!status || !grup || !pilih) return;
    function atur() {
        var perlu = status.value === 'Digantikan';
        grup.hidden = !perlu;
        pilih.disabled = !perlu;
        if (!perlu) pilih.value = '';
    }
    status.addEventListener('change', atur);
    atur();
})();
</script>

<?php kaki(); ?>
