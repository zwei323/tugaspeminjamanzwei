<?php
require 'lib.php';
$c = ['t'=>'kategori','pk'=>'id_kategori','title'=>'Kategori','opt'=>['deskripsi'],
  'f'=>['nama_kategori'=>['Nama Kategori','text'],'deskripsi'=>['Deskripsi','text']],
  'cols'=>['nama_kategori','deskripsi'],'sql'=>'SELECT * FROM kategori ORDER BY id_kategori'];
crud_handle($c);
page_start('Kategori'); crud_view($c); page_end();
