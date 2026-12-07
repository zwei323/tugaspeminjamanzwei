<?php
require 'lib.php';
// Filter
$dari = $_GET['dari'] ?? ''; $sampai = $_GET['sampai'] ?? ''; $st = $_GET['status'] ?? ''; $kat = $_GET['kategori'] ?? '';
$w = []; $p = [];
if ($dari !== '')   { $w[] = 'tgl_pinjam >= ?';   $p[] = $dari; }
if ($sampai !== '') { $w[] = 'tgl_pinjam <= ?';   $p[] = $sampai; }
if ($st !== '')     { $w[] = 'status = ?';        $p[] = $st; }
if ($kat !== '')    { $w[] = 'nama_kategori = ?'; $p[] = $kat; }
$rows = q('SELECT * FROM v_laporan_peminjaman'.($w ? ' WHERE '.implode(' AND ', $w) : '').' ORDER BY tgl_pinjam DESC, id_peminjaman DESC', $p)->fetchAll();

// Hitung hari terlambat per baris
$today = date('Y-m-d'); $tot = ['jumlah' => 0, 'denda' => 0, 'telat' => 0];
foreach ($rows as &$r) {
    $acuan = $r['status'] === 'dikembalikan' ? $r['tgl_kembali'] : ($r['status'] === 'disetujui' ? $today : null);
    $r['terlambat_hari'] = $acuan ? max(0, (int)((strtotime($acuan) - strtotime($r['tgl_kembali_rencana'])) / 86400)) : 0;
    if ($r['terlambat_hari'] > 0) $tot['telat']++;
    $tot['jumlah'] += $r['jumlah']; $tot['denda'] += $r['denda'];
}
unset($r);

// Ekspor CSV (dibuka di Excel)
if (isset($_GET['csv'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan_peminjaman_'.date('Ymd').'.csv"');
    $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
    $cols = ['id_peminjaman','peminjam','nama_barang','nama_kategori','jumlah','tgl_pinjam','tgl_kembali_rencana','tgl_kembali','terlambat_hari','denda','status'];
    fputcsv($o, $cols);
    foreach ($rows as $r) fputcsv($o, array_map(fn($c) => $r[$c], $cols));
    exit;
}

page_start('Laporan Peminjaman');
$kats = q('SELECT nama_kategori FROM kategori ORDER BY nama_kategori')->fetchAll(PDO::FETCH_COLUMN);
$sel = fn($v, $cur) => ((string)$v === (string)$cur ? ' selected' : '');
?>
<style>.printonly{display:none}@media print{.side,.noprint{display:none!important}.main{margin:0;padding:0}.printonly{display:block;margin-bottom:10px}
body{background:#fff;color:#000}.card{border:0;padding:0}.b{background:none!important;color:#000!important;padding:0}}</style>

<div class="card noprint"><h3>Filter</h3>
<form method="get" class="grid">
<label>Tgl Pinjam Dari<input type="date" name="dari" value="<?= e($dari) ?>"></label>
<label>Sampai<input type="date" name="sampai" value="<?= e($sampai) ?>"></label>
<label>Status<select name="status"><option value="">Semua</option>
<?php foreach (['menunggu','disetujui','ditolak','dikembalikan'] as $s) echo '<option'.$sel($s, $st).'>'.$s.'</option>'; ?></select></label>
<label>Kategori<select name="kategori"><option value="">Semua</option>
<?php foreach ($kats as $k) echo '<option'.$sel($k, $kat).'>'.e($k).'</option>'; ?></select></label>
<div><button>Tampilkan</button> <a class="btn g" href="laporan.php">Reset</a></div>
</form></div>

<div class="printonly"><b>Laporan Peminjaman Barang</b><br>Periode: <?= e($dari ?: 'awal') ?> s/d <?= e($sampai ?: 'sekarang') ?> | Dicetak: <?= date('d-m-Y H:i') ?></div>

<div class="stats">
<div><b><?= count($rows) ?></b><span>Total Transaksi</span></div>
<div><b><?= $tot['jumlah'] ?></b><span>Total Unit Dipinjam</span></div>
<div><b><?= $tot['telat'] ?></b><span>Transaksi Terlambat</span></div>
<div><b><?= number_format($tot['denda'], 0, ',', '.') ?></b><span>Total Denda (Rp)</span></div>
</div>

<div class="card">
<div class="noprint" style="margin-bottom:12px">
<button type="button" onclick="window.print()">🖨 Cetak</button>
<a class="btn g" href="?<?= e(http_build_query(array_merge($_GET, ['csv' => 1]))) ?>">⬇ Ekspor CSV</a></div>
<?php
foreach ($rows as &$r) $r['denda'] = number_format($r['denda'], 0, ',', '.');
unset($r);
table($rows, ['id_peminjaman','peminjam','nama_barang','nama_kategori','jumlah','tgl_pinjam','tgl_kembali_rencana','tgl_kembali','terlambat_hari','denda','status']);
?></div>
<?php page_end();
