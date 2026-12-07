<?php
require 'lib.php';
$r = q('SELECT pg.id_pengembalian,pg.tgl_kembali,pg.kondisi_kembali,pg.hari_terlambat,pg.denda,pg.catatan,
        p.id_peminjaman,p.jumlah,p.tgl_pinjam,p.tgl_kembali_rencana,
        u.nama_lengkap peminjam,b.nama_barang,b.kode_barang,pet.nama_lengkap petugas
    FROM pengembalian pg
    JOIN peminjaman p ON p.id_peminjaman=pg.id_peminjaman
    JOIN users u ON u.id_user=p.id_user
    JOIN barang b ON b.id_barang=p.id_barang
    JOIN users pet ON pet.id_user=pg.id_petugas
    WHERE pg.id_peminjaman=?', [(int)($_GET['id'] ?? 0)])->fetch();
if (!$r) die('Data pengembalian tidak ditemukan');
$d = fn($x) => date('d/m/Y', strtotime($x));
$row = fn($l, $v) => '<div class="r"><span>'.$l.'</span><b>'.e($v).'</b></div>';
?><!DOCTYPE html><html lang="id"><head><meta charset="utf-8">
<title>Struk Pengembalian #<?= $r['id_pengembalian'] ?></title>
<style>
@page{size:80mm auto;margin:4mm}
body{font:12px/1.5 "Courier New",monospace;color:#000;background:#eee;margin:0}
.s{width:72mm;margin:12px auto;background:#fff;padding:10px}
.c{text-align:center}.r{display:flex;justify-content:space-between;gap:8px}.r b{font-weight:600;text-align:right}
hr{border:0;border-top:1px dashed #000;margin:7px 0}.big{font-size:14px}
.no{text-align:center;margin:10px}.no button{padding:8px 16px;font:inherit;cursor:pointer}
@media print{body{background:#fff}.s{margin:0;width:auto;padding:0}.no{display:none}}
</style></head><body onload="window.print()">
<div class="s">
<div class="c"><b class="big">STRUK PENGEMBALIAN</b><br>Sistem Peminjaman Barang</div><hr>
<?= $row('No. Struk', 'KMB-'.str_pad($r['id_pengembalian'], 5, '0', STR_PAD_LEFT)) ?>
<?= $row('No. Pinjam', '#'.$r['id_peminjaman']) ?>
<?= $row('Peminjam', $r['peminjam']) ?>
<hr>
<div><b><?= e($r['nama_barang']) ?></b><br><?= e($r['kode_barang']) ?> &times; <?= $r['jumlah'] ?></div>
<hr>
<?= $row('Tgl Pinjam', $d($r['tgl_pinjam'])) ?>
<?= $row('Rencana Kembali', $d($r['tgl_kembali_rencana'])) ?>
<?= $row('Tgl Kembali', $d($r['tgl_kembali'])) ?>
<?= $row('Kondisi', $r['kondisi_kembali']) ?>
<?= $row('Terlambat', $r['hari_terlambat'].' hari') ?>
<hr>
<div class="r big"><span>DENDA</span><b>Rp <?= number_format($r['denda'], 0, ',', '.') ?></b></div>
<?php if ($r['catatan']) echo '<hr><div>Catatan: '.e($r['catatan']).'</div>'; ?>
<hr>
<?= $row('Petugas', $r['petugas']) ?>
<div class="c" style="margin-top:8px">Dicetak <?= date('d/m/Y H:i') ?><br>Terima kasih. Simpan struk ini<br>sebagai bukti pengembalian.</div>
</div>
<div class="no"><button onclick="window.print()">🖨 Cetak</button> <button onclick="window.close()">Tutup</button></div>
</body></html>
