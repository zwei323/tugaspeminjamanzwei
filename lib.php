<?php
// Fungsi bersama untuk semua halaman admin (wajib login admin)
require 'config.php'; need_admin();
$A = $_SESSION['u']; $adm = (int)$A['id_user'];
$kond = ['baik','rusak ringan','rusak berat'];
$NAV = ['index.php'=>'Dashboard','users.php'=>'Pengguna','kategori.php'=>'Kategori','barang.php'=>'Barang',
        'peminjaman.php'=>'Peminjaman','pengembalian.php'=>'Pengembalian','laporan.php'=>'Laporan','log.php'=>'Log Aktivitas'];

function back(){ header('Location: '.basename($_SERVER['SCRIPT_NAME'])); exit; }
function post_guard(){ if (!hash_equals(csrf(), $_POST['t'] ?? '')) die('Token tidak valid'); }
function run(callable $fn){
    try { $fn(); } catch (Throwable $x) {
        $m = preg_replace('/^SQLSTATE\[\w+\]:.*?: \d+ /', '', $x->getMessage());
        if (str_contains($m, 'Duplicate')) $m = 'Data duplikat (kode/username/nama sudah dipakai)';
        elseif (str_contains($m, 'foreign key')) $m = 'Data tidak bisa diubah/dihapus karena masih dipakai data lain';
        flash($m, 'err');
    }
    back();
}
function badge($s){ return '<span class="b b-'.e(str_replace(' ', '-', $s)).'">'.e($s).'</span>'; }
function table($rows, $cols, $extra = null){
    echo '<table><tr><th>#</th>'; foreach ($cols as $c) echo '<th>'.e(str_replace('_', ' ', $c)).'</th>'; echo $extra ? '<th>Aksi</th>' : '', '</tr>';
    foreach ($rows as $i => $r) {
        echo '<tr><td>'.($i + 1).'</td>';
        foreach ($cols as $c) echo '<td>'.($c === 'gambar' ? ($r[$c] ? '<img src="uploads/'.e($r[$c]).'" style="width:52px;height:52px;object-fit:cover;border-radius:8px">' : '<span style="color:var(--mu)">-</span>')
            : (in_array($c, ['status','kondisi','kondisi_kembali','role']) ? badge($r[$c]) : e($r[$c]))).'</td>';
        echo $extra ? '<td>'.$extra($r).'</td>' : '', '</tr>';
    }
    if (!$rows) echo '<tr><td colspan="'.(count($cols) + 2).'" style="color:var(--mu)">Belum ada data</td></tr>';
    echo '</table>';
}
function form($a, $id, $inner, $btn, $cls = ''){
    return '<form method="post" style="display:inline" '.($a === 'del' ? 'onsubmit="return confirm(\'Yakin hapus?\')"' : '').'>'.tok()
        .'<input type="hidden" name="a" value="'.$a.'"><input type="hidden" name="id" value="'.$id.'">'.$inner.'<button class="btn s '.$cls.'">'.$btn.'</button></form>';
}
function page_start($title){
    global $A, $NAV; $cur = basename($_SERVER['SCRIPT_NAME']);
    head($title); ?>
<div class="side"><h2>📦 Peminjaman Barang</h2>
<?php foreach ($NAV as $f => $l) echo '<a href="'.$f.'" class="'.($f === $cur ? 'on' : '').'">'.$l.'</a>'; ?>
<hr style="border:0;border-top:1px solid var(--ln);margin:14px 0"><div style="padding:0 12px;color:var(--mu);font-size:12px"><?= e($A['nama_lengkap']) ?></div>
<a href="logout.php">Keluar</a></div>
<div class="main"><h1><?= e($title) ?></h1>
<?php if (isset($_SESSION['f'])) { [$t, $m] = $_SESSION['f']; unset($_SESSION['f']); echo '<div class="msg '.$t.'">'.e($m).'</div>'; }
}
function page_end(){ echo '</div></body></html>'; }

// ---------- CRUD generik (dipakai users.php, kategori.php, barang.php) ----------
function crud_handle($c){
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
    post_guard(); $a = $_POST['a'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    run(function () use ($c, $a, $id) {
        global $adm;
        if ($a === 'save') {
            $cols = []; $v = [];
            foreach ($c['f'] as $k => $f) {
                if ($f[1] === 'file') {
                    $fl = $_FILES[$k] ?? null;
                    if (!$fl || $fl['error'] === UPLOAD_ERR_NO_FILE) continue;
                    if ($fl['error'] !== UPLOAD_ERR_OK || $fl['size'] > 2097152) throw new Exception('Gambar gagal diunggah (maks 2 MB)');
                    $ext = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif'][(new finfo(FILEINFO_MIME_TYPE))->file($fl['tmp_name'])] ?? null;
                    if (!$ext) throw new Exception('Format gambar harus JPG, PNG, WEBP, atau GIF');
                    if (!is_dir('uploads')) mkdir('uploads', 0755);
                    $nm = bin2hex(random_bytes(8)).'.'.$ext;
                    move_uploaded_file($fl['tmp_name'], "uploads/$nm");
                    if ($id && ($old = q("SELECT $k FROM {$c['t']} WHERE {$c['pk']}=?", [$id])->fetchColumn())) @unlink('uploads/'.basename($old));
                    $cols[] = $k; $v[] = $nm; continue;
                }
                $x = trim($_POST[$k] ?? '');
                if ($f[1] === 'password') {
                    if ($x === '' && $id) continue;
                    if ($x === '') throw new Exception('Password wajib diisi');
                    $x = hash('sha256', $x);
                } elseif ($x === '') $x = $k === 'barcode' ? trim($_POST['kode_barang'] ?? '') : null;
                $cols[] = $k; $v[] = $x;
            }
            if ($id) q("UPDATE {$c['t']} SET ".implode(',', array_map(fn($k)=>"$k=?", $cols))." WHERE {$c['pk']}=?", [...$v, $id]);
            else q("INSERT INTO {$c['t']} (".implode(',', $cols).") VALUES (".implode(',', array_fill(0, count($cols), '?')).")", $v);
            flash('Data berhasil disimpan');
        } elseif ($a === 'del') {
            if ($c['t'] === 'users' && $id === $adm) throw new Exception('Tidak bisa menghapus akun sendiri');
            $old = $c['t'] === 'barang' ? q('SELECT gambar FROM barang WHERE id_barang=?', [$id])->fetchColumn() : null;
            q("DELETE FROM {$c['t']} WHERE {$c['pk']}=?", [$id]);
            if ($old) @unlink('uploads/'.basename($old));
            flash('Data dihapus');
        }
    });
}
function crud_view($c){
    $self = basename($_SERVER['SCRIPT_NAME']); $id = (int)($_GET['edit'] ?? 0);
    $row = $id ? q("SELECT * FROM {$c['t']} WHERE {$c['pk']}=?", [$id])->fetch() : [];
    echo '<div class="card"><h3>'.($id ? 'Edit' : 'Tambah').' '.$c['title'].'</h3><form method="post" class="grid" enctype="multipart/form-data">'.tok()
        .'<input type="hidden" name="a" value="save"><input type="hidden" name="id" value="'.$id.'">';
    foreach ($c['f'] as $k => $f) {
        $val = $f[1] === 'password' ? '' : ($row[$k] ?? '');
        $req = ($f[1] === 'password' ? !$id : !in_array($k, $c['opt'])) ? 'required' : '';
        echo '<label>'.$f[0];
        if ($f[1] === 'select') {
            $o = $f[2] instanceof Closure ? $f[2]() : $f[2]; $list = array_is_list($o);
            echo '<select name="'.$k.'">';
            foreach ($o as $ov => $ol) { if ($list) $ov = $ol; echo '<option value="'.e($ov).'"'.((string)$ov === (string)$val ? ' selected' : '').'>'.e($ol).'</option>'; }
            echo '</select>';
        } elseif ($f[1] === 'file') {
            echo ($row[$k] ?? '') ? '<img src="uploads/'.e($row[$k]).'" style="width:80px;height:80px;object-fit:cover;border-radius:8px">' : '';
            echo '<input type="file" name="'.$k.'" accept="image/jpeg,image/png,image/webp,image/gif">'.($id ? '<small>Kosongkan jika tidak diganti</small>' : '');
        } else echo '<input name="'.$k.'" type="'.$f[1].'" value="'.e($val).'" '.$req.($f[1] === 'number' ? ' min="0"' : '').($f[1] === 'password' && $id ? ' placeholder="kosong = tidak diubah"' : '').'>';
        echo '</label>';
    }
    echo '<div><button>Simpan</button> '.($id ? '<a class="btn g" href="'.$self.'">Batal</a>' : '').'</div></form></div><div class="card">';
    table(q($c['sql'])->fetchAll(), $c['cols'], fn($r) => (isset($c['extra']) ? $c['extra']($r) : '').'<a class="btn s g" href="'.$self.'?edit='.$r[$c['pk']].'">Edit</a> '.form('del', $r[$c['pk']], '', 'Hapus', 'r'));
    echo '</div>';
}

// ---------- Scan barcode: scanner USB (ketik + Enter) dan kamera (Chrome/Edge) ----------
function scan_box($name, $val = '', $submit = true, $auto = true){
    static $js = false;
    $id = 'sc_'.$name;
    $o = '<input id="'.$id.'" name="'.$name.'" value="'.e($val).'" placeholder="Arahkan scanner / ketik barcode, lalu Enter" autocomplete="off" '
       .($auto ? 'autofocus ' : '').($submit ? 'data-submit="1" ' : '').'style="min-width:250px">'
       .'<button type="button" class="btn g" onclick="camScan(document.getElementById(\''.$id.'\'))">📷 Kamera</button>';
    if (!$js) { $js = true; $o .= <<<'HTML'
<video id="cam" playsinline style="display:none;width:100%;max-width:340px;border-radius:10px;margin-top:8px"></video>
<script>
async function camScan(inp){
  if(!('BarcodeDetector' in window)){alert('Browser belum mendukung scan kamera. Gunakan Chrome/Edge, atau scanner USB.');return;}
  const v=document.getElementById('cam');
  try{var s=await navigator.mediaDevices.getUserMedia({video:{facingMode:'environment'}});}catch(e){alert('Kamera tidak bisa diakses (butuh localhost/HTTPS & izin kamera).');return;}
  v.srcObject=s;v.style.display='block';await v.play();
  const d=new BarcodeDetector(),t=setInterval(async()=>{
    const c=await d.detect(v).catch(()=>[]);
    if(c.length){clearInterval(t);s.getTracks().forEach(x=>x.stop());v.style.display='none';inp.value=c[0].rawValue;
      inp.dispatchEvent(new Event('scan'));if(inp.dataset.submit&&inp.form)inp.form.submit();}
  },300);
}
</script>
HTML; }
    return $o;
}

// ---------- Code 128-B (SVG, tanpa library) ----------
function code128_svg($text, $h = '13mm'){
    static $P = ['11011001100','11001101100','11001100110','10010011000','10010001100','10001001100','10011001000','10011000100','10001100100','11001001000','11001000100','11000100100','10110011100','10011011100','10011001110','10111001100','10011101100','10011100110','11001110010','11001011100','11001001110','11011100100','11001110100','11101101110','11101001100','11100101100','11100100110','11101100100','11100110100','11100110010','11011011000','11011000110','11000110110','10100011000','10001011000','10001000110','10110001000','10001101000','10001100010','11010001000','11000101000','11000100010','10110111000','10110001110','10001101110','10111011000','10111000110','10001110110','11101110110','11010001110','11000101110','11011101000','11011100010','11011101110','11101011000','11101000110','11100010110','11101101000','11101100010','11100011010','11101111010','11001000010','11110001010','10100110000','10100001100','10010110000','10010000110','10000101100','10000100110','10110010000','10110000100','10011010000','10011000010','10000110100','10000110010','11000010010','11001010000','11110111010','11000010100','10001111010','10100111100','10010111100','10010011110','10111100100','10011110100','10011110010','11110100100','11110010100','11110010010','11011011110','11011110110','11110110110','10101111000','10100011110','10001011110','10111101000','10111100010','11110101000','11110100010','10111011110','10111101110','11101011110','11110101110','11010000100','11010010000','11010011100'];
    $text = preg_replace('/[^\x20-\x7E]/', '', (string)$text); if ($text === '') return '';
    $seq = [104]; $sum = 104;
    foreach (str_split($text) as $i => $ch) { $v = ord($ch) - 32; $seq[] = $v; $sum += ($i + 1) * $v; }
    $seq[] = $sum % 103;
    $bits = ''; foreach ($seq as $v) $bits .= $P[$v]; $bits .= '11000111010'.'11';
    $d = ''; $n = strlen($bits);
    for ($i = 0; $i < $n; ) { if ($bits[$i] === '1') { $j = $i; while ($j < $n && $bits[$j] === '1') $j++; $d .= "M$i 0h".($j - $i)."v1h-".($j - $i)."z"; $i = $j; } else $i++; }
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="-10 0 '.($n + 20).' 1" preserveAspectRatio="none" shape-rendering="crispEdges" style="width:100%;height:'.$h.'"><path d="'.$d.'"/></svg>';
}
