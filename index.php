<?php
require 'lib.php';
page_start('Dashboard');
$s = fn($sql) => q($sql)->fetchColumn();
$st = ['Jenis Barang'=>$s('SELECT COUNT(*) FROM barang'),'Total Stok Tersedia'=>$s('SELECT COALESCE(SUM(stok),0) FROM barang'),
    'Pengguna Aktif'=>$s("SELECT COUNT(*) FROM users WHERE status='aktif'"),'Menunggu Persetujuan'=>$s("SELECT COUNT(*) FROM peminjaman WHERE status='menunggu'"),
    'Sedang Dipinjam'=>$s("SELECT COUNT(*) FROM peminjaman WHERE status='disetujui'"),
    'Terlambat'=>$s("SELECT COUNT(*) FROM peminjaman WHERE status='disetujui' AND tgl_kembali_rencana<CURDATE()"),
    'Total Denda (Rp)'=>number_format($s('SELECT COALESCE(SUM(denda),0) FROM pengembalian'), 0, ',', '.')];
echo '<div class="stats">'; foreach ($st as $l => $n) echo "<div><b>$n</b><span>$l</span></div>"; echo '</div>';
echo '<div class="card"><h3>Inventaris</h3>';
table(q('SELECT * FROM v_inventaris_barang ORDER BY id_barang')->fetchAll(), ['kode_barang','nama_barang','nama_kategori','kondisi','stok_tersedia','sedang_dipinjam','total_aset']);
echo '</div><div class="card"><h3>Aktivitas Terbaru</h3>';
table(q('SELECT l.*,u.username FROM log_aktivitas l LEFT JOIN users u USING(id_user) ORDER BY waktu DESC,id_log DESC LIMIT 8')->fetchAll(), ['waktu','username','aktivitas','keterangan']);
echo '</div>'; page_end();
