<?php
require 'lib.php';
page_start('Pengembalian');
echo '<div class="card">';
table(q('SELECT pg.*,u.nama_lengkap peminjam,b.nama_barang,pet.nama_lengkap petugas FROM pengembalian pg JOIN peminjaman p USING(id_peminjaman)
    JOIN users u ON u.id_user=p.id_user JOIN barang b ON b.id_barang=p.id_barang JOIN users pet ON pet.id_user=pg.id_petugas ORDER BY pg.id_pengembalian DESC')->fetchAll(),
    ['id_peminjaman','peminjam','nama_barang','tgl_kembali','kondisi_kembali','hari_terlambat','denda','petugas'],
    fn($r) => '<a class="btn s" target="_blank" href="struk.php?id='.$r['id_peminjaman'].'">🧾 Cetak Struk</a>');
echo '</div>'; page_end();
