<?php
require 'lib.php';
$c = ['t'=>'users','pk'=>'id_user','title'=>'Pengguna','opt'=>['no_telp'],
  'f'=>['nama_lengkap'=>['Nama Lengkap','text'],'username'=>['Username','text'],'password'=>['Password','password'],
        'role'=>['Role','select',['admin','petugas','peminjam']],'no_telp'=>['No. Telp','text'],'status'=>['Status','select',['aktif','nonaktif']]],
  'cols'=>['nama_lengkap','username','role','no_telp','status'],'sql'=>'SELECT * FROM users ORDER BY id_user'];
crud_handle($c);
page_start('Pengguna'); crud_view($c); page_end();
