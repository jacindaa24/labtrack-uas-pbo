<?php
// Halaman: Riwayat Pengembalian (admin).
// Alur: baca filter (kata kunci, tanggal mulai, tanggal akhir) -> validasi periode -> PengembalianRepository::semua()
// dan rekap() -> tampilkan statistik dan tabel. Dengan parameter mode=pdf, halaman yang sama menampilkan rekap
// bertata letak cetak (tanpa sidebar) yang dapat disimpan sebagai PDF.
require_once __DIR__ . '/../app/bootstrap.php';

// Hanya admin yang boleh membuka halaman ini (selain itu 403 atau diarahkan ke login)
$user = Guard::requireRole('admin');
$pageTitle = 'Riwayat Pengembalian';
$repo = new PengembalianRepository();

// Baca tanggal berformat Y-m-d dari form. Return null kalau kosong atau tidak valid.
function bacaTanggal(string $nilai): ?string
{
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $nilai);
    $err = DateTimeImmutable::getLastErrors();
    if (!$d || ($err && ($err['warning_count'] || $err['error_count'])) || $d->format('Y-m-d') !== $nilai) {
        return null;
    }
    return $nilai;
}

$q          = trim($_GET['q'] ?? '');
$dariRaw    = trim($_GET['dari'] ?? '');
$sampaiRaw  = trim($_GET['sampai'] ?? '');
$dari       = $dariRaw !== '' ? bacaTanggal($dariRaw) : null;
$sampai     = $sampaiRaw !== '' ? bacaTanggal($sampaiRaw) : null;

// Validasi periode
$errors = [];
if ($dariRaw !== '' && $dari === null) {
    $errors[] = 'Format tanggal mulai tidak valid.';
}
if ($sampaiRaw !== '' && $sampai === null) {
    $errors[] = 'Format tanggal akhir tidak valid.';
}
if ($dari !== null && $sampai !== null && $dari > $sampai) {
    $errors[] = 'Tanggal mulai tidak boleh melebihi tanggal akhir.';
}

// Kalau filter tidak valid, data tidak diambil supaya tidak menampilkan hasil yang menyesatkan
if ($errors) {
    $daftar = [];
    $rekap  = ['total_transaksi' => 0, 'total_unit' => 0, 'baik' => 0, 'rusak' => 0, 'perlu_perbaikan' => 0];
} else {
    $daftar = $repo->semua($q, $dari, $sampai);
    $rekap  = $repo->rekap($q, $dari, $sampai);
}

$adaFilter = $q !== '' || $dariRaw !== '' || $sampaiRaw !== '';

// Parameter filter yang sedang aktif (hanya yang terisi), dipakai untuk tautan PDF
$paramFilter = array_filter(['q' => $q, 'dari' => $dari, 'sampai' => $sampai], static fn($v) => $v !== null && $v !== '');
$urlHalaman  = url('admin/riwayat_pengembalian.php');
$urlPdf      = $urlHalaman . '?' . http_build_query($paramFilter + ['mode' => 'pdf']);

// Teks periode untuk layar dan PDF
if ($dari !== null && $sampai !== null) {
    $periode = $dari === $sampai ? tanggal_id($dari) : tanggal_id($dari) . ' sampai ' . tanggal_id($sampai);
} elseif ($dari !== null) {
    $periode = 'Sejak ' . tanggal_id($dari);
} elseif ($sampai !== null) {
    $periode = 'Sampai ' . tanggal_id($sampai);
} else {
    $periode = 'Semua riwayat';
}

// ---------- Mode cetak / simpan PDF (halaman yang sama, tanpa sidebar) ----------
if (($_GET['mode'] ?? '') === 'pdf') {
    if ($errors) {
        http_response_code(400);
        exit('<h1>400</h1><p>' . e(implode(' ', $errors)) . '</p><p><a href="' . e($urlHalaman) . '">Kembali</a></p>');
    }
    $urlKembali = $urlHalaman . ($paramFilter ? '?' . http_build_query($paramFilter) : '');
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Rekap pengembalian - <?= e(APP_NAME) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Semi+Condensed:wght@500;600;700&family=Public+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="<?= e(asset('assets/css/nota.css')) ?>" rel="stylesheet">
</head>
<body>
<div class="bar noprint">
    <a href="<?= e($urlKembali) ?>">&larr; Kembali</a>
    <span class="hint">Klik Unduh PDF, lalu pada pilihan printer pilih "Simpan sebagai PDF".</span>
    <button type="button" class="btn" data-print>Unduh PDF</button>
</div>

<main class="paper rekap">
    <div class="head">
        <div class="brand">
            <span class="logo"><?= barcode_svg(APP_NAME) ?></span>
            <span><b><?= e(APP_NAME) ?></b><small>Inventaris laboratorium</small></span>
        </div>
        <div class="judul"><h1>Rekap pengembalian</h1><span><?= e($periode) ?></span></div>
    </div>

    <dl class="meta" style="grid-template-columns:repeat(3,1fr)">
        <div><dt>Periode tanggal pengembalian</dt><dd><?= e($periode) ?></dd></div>
        <div><dt>Pencarian</dt><dd><?= $q !== '' ? e($q) : 'Tanpa pencarian' ?></dd></div>
        <div><dt>Dicetak oleh</dt><dd><?= e($user->getNama()) ?></dd></div>
    </dl>

    <div class="ringkas">
        <div><b><?= $rekap['total_transaksi'] ?></b><span>transaksi pengembalian</span></div>
        <div><b><?= $rekap['total_unit'] ?></b><span>unit dikembalikan</span></div>
        <div><b><?= $rekap['baik'] ?></b><span>kondisi baik</span></div>
        <div><b><?= $rekap['rusak'] ?></b><span>kondisi rusak</span></div>
        <div><b><?= $rekap['perlu_perbaikan'] ?></b><span>perlu perbaikan</span></div>
    </div>

    <div class="cut"></div>

    <table>
        <thead>
            <tr><th class="no">No</th><th>ID</th><th>Waktu</th><th>Peminjam</th><th>Unit dikembalikan</th><th>Diproses oleh</th><th>Catatan</th></tr>
        </thead>
        <tbody>
        <?php if (!$daftar): ?>
            <tr><td colspan="7" class="muted" style="text-align:center">Tidak ada data pengembalian pada filter ini.</td></tr>
        <?php endif; ?>
        <?php foreach ($daftar as $i => $r): ?>
            <tr>
                <td class="no"><?= $i + 1 ?></td>
                <td class="kd">#<?= (int)$r['id_pengembalian'] ?></td>
                <td><?= e(date('d/m/Y H.i', strtotime($r['tanggal_pengembalian']))) ?></td>
                <td><?= e($r['nama_peminjam']) ?></td>
                <td><?= e($r['unit_kembali']) ?></td>
                <td><?= e($r['nama_admin']) ?></td>
                <td><?= e($r['catatan'] ?? '-') ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr><td colspan="7">Total: <?= $rekap['total_transaksi'] ?> transaksi, <?= $rekap['total_unit'] ?> unit (baik <?= $rekap['baik'] ?>, rusak <?= $rekap['rusak'] ?>, perlu perbaikan <?= $rekap['perlu_perbaikan'] ?>)</td></tr></tfoot>
    </table>

    <p class="foot">Dicetak <?= e(tanggal_id()) ?>, <?= e(date('H.i')) ?> WIB oleh <?= e($user->getNama()) ?>. Dokumen ini dibuat otomatis oleh <?= e(APP_NAME) ?>.</p>
</main>

<script src="<?= e(asset('assets/js/nota.js')) ?>"></script>
</body>
</html>
<?php
    exit;
}

// ---------- Tampilan halaman admin ----------
require __DIR__ . '/../includes/header.php';
?>

<h3 class="mb-4">Riwayat Pengembalian</h3>

<?php foreach ($errors as $pesan): ?>
    <div class="alert alert-danger"><?= e($pesan) ?></div>
<?php endforeach; ?>

<form method="GET" class="row g-2 mb-3 align-items-end" id="form-filter">
    <div class="col-md-4">
        <label for="q" class="form-label">Pencarian</label>
        <input type="text" id="q" name="q" class="form-control" placeholder="Cari peminjam atau kode unit..." value="<?= e($q) ?>">
    </div>
    <div class="col-6 col-md-2">
        <label for="dari" class="form-label">Tanggal mulai</label>
        <input type="date" id="dari" name="dari" class="form-control" value="<?= e($dariRaw) ?>">
    </div>
    <div class="col-6 col-md-2">
        <label for="sampai" class="form-label">Tanggal akhir</label>
        <input type="date" id="sampai" name="sampai" class="form-control" value="<?= e($sampaiRaw) ?>">
    </div>
    <div class="col-12 col-md-auto">
        <button type="submit" class="btn btn-primary">Terapkan</button>
        <?php if ($adaFilter): ?><a href="<?= e($urlHalaman) ?>" class="btn btn-outline-primary">Reset</a><?php endif; ?>
        <?php if (!$errors && $daftar): ?>
            <a href="<?= e($urlPdf) ?>" target="_blank" rel="noopener" class="btn btn-yellow">Rekap PDF</a>
        <?php else: ?>
            <span class="btn btn-yellow disabled" aria-disabled="true" title="Tidak ada data untuk dicetak">Rekap PDF</span>
        <?php endif; ?>
    </div>
</form>

<div class="row g-3 mb-2">
    <div class="col-6 col-lg">
        <div class="card text-center" style="background:var(--yellow)"><div class="card-body py-2">
            <span class="num d-block fs-1"><?= $rekap['total_transaksi'] ?></span><small>transaksi pengembalian</small>
        </div></div>
    </div>
    <div class="col-6 col-lg">
        <div class="card text-center"><div class="card-body py-2">
            <span class="num d-block fs-1"><?= $rekap['total_unit'] ?></span><small>unit dikembalikan</small>
        </div></div>
    </div>
    <div class="col-6 col-lg">
        <div class="card text-center"><div class="card-body py-2">
            <span class="num d-block fs-1" style="color:var(--green)"><?= $rekap['baik'] ?></span><small>kondisi baik</small>
        </div></div>
    </div>
    <div class="col-6 col-lg">
        <div class="card text-center"><div class="card-body py-2">
            <span class="num d-block fs-1"<?= $rekap['rusak'] > 0 ? ' style="color:var(--red)"' : '' ?>><?= $rekap['rusak'] ?></span><small>kondisi rusak</small>
        </div></div>
    </div>
    <div class="col-12 col-lg">
        <div class="card text-center"><div class="card-body py-2">
            <span class="num d-block fs-1"><?= $rekap['perlu_perbaikan'] ?></span><small>perlu perbaikan</small>
        </div></div>
    </div>
</div>
<p class="text-muted small mb-3">Periode: <strong><?= e($periode) ?></strong>. Rekap mengikuti pencarian dan periode yang diterapkan; kondisi dihitung per unit yang dikembalikan.</p>

<div class="table-responsive">
<table class="table table-striped table-hover bg-white align-middle">
    <thead class="table-light">
        <tr><th>#</th><th>Waktu</th><th>Peminjam</th><th>Unit dikembalikan</th><th>Diproses oleh</th><th>Catatan</th><th>Aksi</th></tr>
    </thead>
    <tbody>
    <?php if (!$daftar): ?>
        <tr><td colspan="7" class="text-center text-muted"><?= $adaFilter ? 'Tidak ada data pengembalian yang sesuai dengan filter.' : 'Belum ada riwayat pengembalian.' ?></td></tr>
    <?php endif; ?>
    <?php foreach ($daftar as $r): ?>
        <tr>
            <td>#<?= (int)$r['id_pengembalian'] ?></td>
            <td><?= e(date('d/m/Y H:i', strtotime($r['tanggal_pengembalian']))) ?></td>
            <td><?= e($r['nama_peminjam']) ?></td>
            <td><?= e($r['unit_kembali']) ?></td>
            <td><?= e($r['nama_admin']) ?></td>
            <td><?= e($r['catatan'] ?? '-') ?></td>
            <td><a href="<?= e(url('admin/pengembalian_proses.php?id=' . (int)$r['id_peminjaman'])) ?>" class="btn btn-sm btn-primary">Detail</a></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>

<script>
// Validasi di browser: tanggal akhir tidak boleh lebih awal dari tanggal mulai (server tetap memeriksa ulang)
(function () {
    var dari = document.getElementById('dari');
    var sampai = document.getElementById('sampai');
    if (!dari || !sampai) return;
    function cek() {
        sampai.min = dari.value || '';
        dari.max = sampai.value || '';
        var salah = dari.value && sampai.value && dari.value > sampai.value;
        sampai.setCustomValidity(salah ? 'Tanggal akhir tidak boleh lebih awal dari tanggal mulai.' : '');
    }
    dari.addEventListener('input', cek);
    sampai.addEventListener('input', cek);
    cek();
})();
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>