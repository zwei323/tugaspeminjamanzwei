<?php
require 'lib.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    post_guard(); $a = $_POST['a'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    run(function () use ($a, $id, $adm) {
        if ($a === 'ajuan') {
            $r = q('CALL sp_ajukan_peminjaman(?,?,?,?,?)', [$_POST['u'], $_POST['b'], $_POST['j'], $_POST['tp'], $_POST['tk']]); $r->fetchAll(); $r->closeCursor();
            flash('Pengajuan dibuat');
        } elseif ($a === 'setuju') {
            $r = q('CALL sp_setujui_peminjaman(?,?)', [$id, $adm]); $m = $r->fetchColumn(); $r->closeCursor();
            flash($m, str_starts_with($m, 'BERHASIL') ? 'ok' : 'err');
        } elseif ($a === 'tolak') {
            $r = q('CALL sp_tolak_peminjaman(?,?,?)', [$id, $adm, trim($_POST['cat'] ?? '') ?: 'Ditolak admin']); $r->fetchAll(); $r->closeCursor();
            flash('Peminjaman ditolak');
        } elseif ($a === 'kembali') {
            $r = q('CALL sp_proses_pengembalian(?,?,?,?)', [$id, $adm, $_POST['tgl'], $_POST['kondisi']]); $d = $r->fetch(); $r->closeCursor();
            flash("Pengembalian diproses. Terlambat {$d['hari_terlambat']} hari, denda Rp ".number_format($d['denda'], 0, ',', '.'));
        }
    });
}
page_start('Peminjaman');
$us = q("SELECT id_user,nama_lengkap FROM users WHERE role='peminjam' AND status='aktif'")->fetchAll(PDO::FETCH_KEY_PAIR);
$bs = q('SELECT id_barang,CONCAT(nama_barang," (stok ",stok,")") FROM barang')->fetchAll(PDO::FETCH_KEY_PAIR);
$opt = fn($a) => implode('', array_map(fn($k, $v) => '<option value="'.$k.'">'.e($v).'</option>', array_keys($a), $a));
echo '<div class="card"><h3>Buat Pengajuan (atas nama peminjam)</h3><form method="post" class="grid">'.tok().'<input type="hidden" name="a" value="ajuan">'
    .'<label>Scan Barcode Barang<div style="display:flex;gap:6px;flex-wrap:wrap">'.scan_box('kode', '', false, false).'</div><small id="hint" style="color:var(--pr)"></small></label>'
    .'<label>Peminjam<select name="u">'.$opt($us).'</select></label><label>Barang<select name="b">'.$opt($bs).'</select></label>'
    .'<label>Jumlah<input type="number" name="j" min="1" value="1" required></label><label>Tgl Pinjam<input type="date" name="tp" value="'.date('Y-m-d').'" required></label>'
    .'<label>Rencana Kembali<input type="date" name="tk" value="'.date('Y-m-d', strtotime('+3 days')).'" required></label><div><button>Ajukan</button></div></form></div>';
$map = [];
foreach (q('SELECT id_barang,barcode,kode_barang,nama_barang FROM barang')->fetchAll() as $b) {
    foreach ([$b['barcode'], $b['kode_barang']] as $k) if ($k) $map[strtolower($k)] = ['id' => $b['id_barang'], 'n' => $b['nama_barang']];
}
echo '<script>const M='.json_encode($map, JSON_HEX_TAG | JSON_HEX_AMP).';
const sc=document.getElementById("sc_kode"),hint=document.getElementById("hint");
function pick(){const k=sc.value.trim().toLowerCase(),m=M[k]||M[k.replace(/-\d{1,3}$/,"")];
 if(m){document.querySelector("[name=b]").value=m.id;hint.textContent="✓ "+m.n+" dipilih";sc.value="";document.querySelector("[name=j]").focus();}
 else{hint.textContent="Barcode tidak ditemukan";sc.select();}}
sc.addEventListener("keydown",e=>{if(e.key==="Enter"){e.preventDefault();pick();}});
sc.addEventListener("scan",pick);</script>';
$sf = $_GET['s'] ?? '';
echo '<div class="card"><div style="margin-bottom:12px"><a class="btn s '.($sf ? 'g' : '').'" href="peminjaman.php">Semua</a> ';
foreach (['menunggu','disetujui','ditolak','dikembalikan'] as $s) echo '<a class="btn s '.($sf === $s ? '' : 'g').'" href="?s='.$s.'">'.ucfirst($s).'</a> ';
echo '</div>';
$rows = q('SELECT p.*,u.nama_lengkap peminjam,b.nama_barang,pet.nama_lengkap petugas FROM peminjaman p JOIN users u ON u.id_user=p.id_user
    JOIN barang b USING(id_barang) LEFT JOIN users pet ON pet.id_user=p.id_petugas '.($sf ? 'WHERE p.status=?' : '').' ORDER BY p.id_peminjaman DESC', $sf ? [$sf] : [])->fetchAll();
table($rows, ['id_peminjaman','peminjam','nama_barang','jumlah','tgl_pinjam','tgl_kembali_rencana','petugas','status','catatan'], function ($r) use ($kond) {
    $id = $r['id_peminjaman'];
    if ($r['status'] === 'menunggu')
        return form('setuju', $id, '', 'Setujui').'<details><summary>Tolak</summary>'.form('tolak', $id, '<input name="cat" placeholder="Alasan">', 'Tolak', 'r').'</details>';
    if ($r['status'] === 'disetujui') {
        $late = $r['tgl_kembali_rencana'] < date('Y-m-d') ? ' <span class="b b-terlambat">terlambat</span>' : '';
        return $late.'<details><summary>Kembalikan</summary>'.form('kembali', $id, '<input type="date" name="tgl" value="'.date('Y-m-d').'" required><select name="kondisi">'
            .implode('', array_map(fn($k) => "<option>$k</option>", $kond)).'</select>', 'Proses').'</details>';
    }
    return $r['status'] === 'dikembalikan' ? '<a class="btn s" target="_blank" href="struk.php?id='.$id.'">🧾 Struk</a>' : '';
});
echo '</div>'; page_end();
