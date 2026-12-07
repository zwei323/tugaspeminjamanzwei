<?php
session_start();
$pdo = new PDO('mysql:host=localhost;dbname=db_peminjaman_barang;charset=utf8mb4', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES); }
function q($sql, $p = []){ global $pdo; $s = $pdo->prepare($sql); $s->execute($p); return $s; }
function csrf(){ return $_SESSION['t'] ??= bin2hex(random_bytes(16)); }
function tok(){ return '<input type="hidden" name="t" value="'.csrf().'">'; }
function flash($m, $t = 'ok'){ $_SESSION['f'] = [$t, $m]; }
function need_admin(){ if (($_SESSION['u']['role'] ?? '') !== 'admin'){ header('Location: login.php'); exit; } }
function head($title){ ?>
<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($title) ?> - Peminjaman Barang</title>
<style>
:root{--bg:#f4f6fb;--card:#fff;--tx:#1b2440;--mu:#6b7490;--pr:#2f5bea;--ln:#e3e7f1}
@media(prefers-color-scheme:dark){:root{--bg:#10131c;--card:#181c28;--tx:#e8ebf5;--mu:#8e97b3;--pr:#6c8cff;--ln:#2a3043}}
*{box-sizing:border-box}body{margin:0;font:14px system-ui,sans-serif;background:var(--bg);color:var(--tx)}
.side{position:fixed;inset:0 auto 0 0;width:210px;background:var(--card);border-right:1px solid var(--ln);padding:18px 12px}
.side h2{font-size:15px;margin:0 8px 18px}.side a{display:block;padding:9px 12px;border-radius:8px;color:var(--tx);text-decoration:none;margin-bottom:2px}
.side a.on,.side a:hover{background:var(--pr);color:#fff}.main{margin-left:210px;padding:24px}
.card{background:var(--card);border:1px solid var(--ln);border-radius:12px;padding:18px;margin-bottom:18px;overflow-x:auto}
h1{font-size:20px;margin:0 0 16px}h3{margin:0 0 12px;font-size:15px}
table{width:100%;border-collapse:collapse}th,td{text-align:left;padding:9px 10px;border-bottom:1px solid var(--ln);vertical-align:top}
th{color:var(--mu);font-size:12px;text-transform:uppercase}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px;align-items:end}
label{display:grid;gap:4px;color:var(--mu);font-size:12px}
input,select{padding:8px 10px;border:1px solid var(--ln);border-radius:8px;background:var(--bg);color:var(--tx);font:inherit}
button,.btn{padding:8px 14px;border:0;border-radius:8px;background:var(--pr);color:#fff;cursor:pointer;font:inherit;text-decoration:none;display:inline-block}
.btn.g{background:var(--ln);color:var(--tx)}.btn.r{background:#d64545}.btn.s{padding:4px 10px;font-size:12px}
.stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px;margin-bottom:18px}
.stats div{background:var(--card);border:1px solid var(--ln);border-radius:12px;padding:16px}.stats b{display:block;font-size:26px}.stats span{color:var(--mu)}
.b{padding:2px 9px;border-radius:20px;font-size:12px;background:var(--ln)}
.b-aktif,.b-baik,.b-disetujui,.b-dikembalikan{background:#d6f5e3;color:#14703d}.b-menunggu,.b-rusak-ringan,.b-petugas{background:#fdf0cc;color:#8a5a00}
.b-ditolak,.b-rusak-berat,.b-nonaktif,.b-terlambat{background:#fbdada;color:#a12525}.b-admin{background:#dfe6ff;color:#2441b3}
.msg{padding:10px 14px;border-radius:8px;margin-bottom:16px}.msg.ok{background:#d6f5e3;color:#14703d}.msg.err{background:#fbdada;color:#a12525}
details summary{cursor:pointer;color:var(--pr)}details form{display:flex;gap:6px;flex-wrap:wrap;margin-top:6px}
@media(max-width:700px){.side{position:static;width:auto}.main{margin:0;padding:14px}}
</style></head><body><?php }
