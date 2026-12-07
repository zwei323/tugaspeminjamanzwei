<?php
require 'lib.php';
$c = ['t'=>'barang','pk'=>'id_barang','title'=>'Barang','opt'=>['barcode','keterangan','gambar'],
  'f'=>['id_kategori'=>['Kategori','select',fn()=>q('SELECT id_kategori,nama_kategori FROM kategori')->fetchAll(PDO::FETCH_KEY_PAIR)],
        'kode_barang'=>['Kode Barang','text'],'barcode'=>['Barcode (kosong = kode)','text'],'nama_barang'=>['Nama Barang','text'],
        'stok'=>['Stok','number'],'kondisi'=>['Kondisi','select',$kond],'keterangan'=>['Keterangan','text'],
        'gambar'=>['Gambar (maks 2 MB)','file']],
  'extra'=>fn($r) => '<a class="btn s" target="_blank" href="barang.php?label='.$r['id_barang'].'">🏷 Label</a> ',
  'cols'=>['gambar','kode_barang','barcode','nama_barang','nama_kategori','stok','kondisi'],
  'sql'=>'SELECT b.*,k.nama_kategori FROM barang b JOIN kategori k USING(id_kategori) ORDER BY b.id_barang'];
crud_handle($c);

// ---------- Cetak label ----------
if (isset($_GET['label'])) {
    $lab = $_GET['label'];
    $ids = $lab === 'all' ? q('SELECT id_barang FROM barang')->fetchAll(PDO::FETCH_COLUMN) : array_values(array_filter(array_map('intval', (array)$lab)));
    if (!$ids) die('Pilih minimal satu barang');
    $n = max(1, min(50, (int)($_GET['n'] ?? 1))); $big = ($_GET['sz'] ?? '') === 'l';
    $mode = ($_GET['m'] ?? 'u') === 'k' ? 'k' : 'u';
    $bs = q('SELECT b.*,k.nama_kategori,b.stok+COALESCE((SELECT SUM(p.jumlah) FROM peminjaman p WHERE p.id_barang=b.id_barang AND p.status=\'disetujui\'),0) AS total FROM barang b JOIN kategori k USING(id_kategori) WHERE b.id_barang IN ('.implode(',', array_fill(0, count($ids), '?')).') ORDER BY b.nama_barang', $ids)->fetchAll();
    $out = ''; $cnt = 0;
    $lbl = function ($b, $code, $info) use ($big, &$out, &$cnt) {
        $cnt++; $out .= '<div class="lb"><b>'.e($b['nama_barang']).'</b>'.code128_svg($code, $big ? '17mm' : '11mm').'<small>'.e($code).' · '.e($info).'</small></div>';
    };
    foreach ($bs as $b) {
        $base = $b['barcode'] ?: $b['kode_barang']; $tot = (int)$b['total'];
        if ($mode === 'u' && $tot > 0) for ($u = 1; $u <= $tot; $u++) $lbl($b, $base.'-'.str_pad($u, max(2, strlen((string)$tot)), '0', STR_PAD_LEFT), "Unit $u/$tot");
        else for ($i = 0; $i < $n; $i++) $lbl($b, $base, $b['nama_kategori']);
    }
    ?><!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>Cetak Label Barang</title>
<style>
@page{margin:6mm}
body{font:11px/1.25 Arial,sans-serif;color:#000;background:#eee;margin:0}
.bar{padding:10px;text-align:center}.bar button{padding:8px 16px;font:inherit;cursor:pointer}
.sheet{display:flex;flex-wrap:wrap;gap:2mm;padding:2mm;justify-content:center}
.lb{width:<?= $big ? '70mm;height:40mm' : '50mm;height:30mm' ?>;box-sizing:border-box;background:#fff;border:1px dashed #888;padding:2mm;
 display:flex;flex-direction:column;justify-content:center;align-items:center;text-align:center;break-inside:avoid;overflow:hidden}
.lb b{font-size:<?= $big ? '13px' : '10.5px' ?>;max-width:100%;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.lb svg{margin:1mm 0}.lb small{font-size:<?= $big ? '10px' : '8.5px' ?>}
@media print{body{background:#fff}.bar{display:none}.sheet{padding:0;justify-content:flex-start}}
</style></head><body onload="window.print()">
<div class="bar"><button onclick="window.print()">🖨 Cetak</button> <button onclick="window.close()">Tutup</button>
 <span style="margin-left:10px"><?= $cnt ?> label (<?= $big ? '70×40' : '50×30' ?> mm)</span></div>
<div class="sheet"><?= $out ?></div></body></html><?php
    exit;
}
page_start('Barang');
$kode = trim($_GET['scan'] ?? '');
echo '<div class="card"><h3>Scan Barcode</h3><form method="get" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">'.scan_box('scan', $kode).'<button>Cari</button></form>';
if ($kode !== '') {
    $b = q('SELECT b.*,k.nama_kategori FROM barang b JOIN kategori k USING(id_kategori) WHERE b.barcode=? OR b.kode_barang=?', [$kode, $kode])->fetch();
    $unit = '';
    if (!$b && preg_match('/^(.+)-(\d{1,3})$/', $kode, $m)) {
        $b = q('SELECT b.*,k.nama_kategori FROM barang b JOIN kategori k USING(id_kategori) WHERE b.barcode=? OR b.kode_barang=?', [$m[1], $m[1]])->fetch();
        $unit = $b ? '<div style="margin-top:6px"><span class="b b-disetujui">Unit ke-'.(int)$m[2].'</span></div>' : '';
    }
    if ($b) echo '<div style="display:flex;gap:14px;margin-top:14px;align-items:center">'
        .($b['gambar'] ? '<img src="uploads/'.e($b['gambar']).'" style="width:90px;height:90px;object-fit:cover;border-radius:10px">' : '')
        .'<div><b style="font-size:16px">'.e($b['nama_barang']).'</b><br><span style="color:var(--mu)">'.e($b['kode_barang']).' · barcode '.e($b['barcode']).' · '.e($b['nama_kategori']).'</span><br>'
        .'Stok: <b>'.$b['stok'].'</b> &nbsp;'.badge($b['kondisi']).$unit.'<a class="btn s" style="margin-top:8px" href="barang.php?edit='.$b['id_barang'].'">Edit barang ini</a></div></div>';
    else echo '<div class="msg err" style="margin:14px 0 0">Barcode <b>'.e($kode).'</b> tidak terdaftar. Tambahkan lewat form di bawah.</div>';
}
echo '</div>';

$semua = q('SELECT id_barang,nama_barang,kode_barang FROM barang ORDER BY nama_barang')->fetchAll();
echo '<div class="card"><h3>Cetak Label Barang</h3><form method="get" target="_blank" class="grid"><label>Pilih barang (Ctrl/Shift untuk banyak)<select name="label[]" multiple size="5">';
foreach ($semua as $b) echo '<option value="'.$b['id_barang'].'">'.e($b['kode_barang'].' - '.$b['nama_barang']).'</option>';
echo '</select></label><label>Mode<select name="m"><option value="u">Per unit (BRG-001-01, -02, ... sebanyak jumlah unit)</option><option value="k">Kode barang saja (salinan)</option></select></label>'
    .'<label>Salinan (mode kode saja)<input type="number" name="n" min="1" max="50" value="1"></label>'
    .'<label>Ukuran<select name="sz"><option value="s">Kecil 50×30 mm</option><option value="l">Sedang 70×40 mm</option></select></label>'
    .'<div><button>🏷 Cetak Terpilih</button> <a class="btn g" target="_blank" href="barang.php?label=all">Cetak Semua</a></div></form></div>';
crud_view($c); page_end();
