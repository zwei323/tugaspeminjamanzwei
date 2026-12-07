<?php
require 'config.php';
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = q("SELECT * FROM users WHERE username=? AND password=? AND role='admin' AND status='aktif'",
        [trim($_POST['username'] ?? ''), hash('sha256', $_POST['password'] ?? '')])->fetch();
    if ($u) {
        session_regenerate_id(true);
        $_SESSION['u'] = $u;
        q("INSERT INTO log_aktivitas (id_user,aktivitas,keterangan) VALUES (?,?,?)", [$u['id_user'], 'LOGIN', 'Admin login ke web']);
        header('Location: index.php'); exit;
    }
    $err = 'Username/password salah, atau bukan akun admin aktif.';
}
head('Login'); ?>
<div style="max-width:360px;margin:12vh auto"><div class="card">
<h1>Login Admin</h1>
<?php if ($err) echo '<div class="msg err">'.e($err).'</div>'; ?>
<form method="post" style="display:grid;gap:12px">
<label>Username<input name="username" required autofocus></label>
<label>Password<input name="password" type="password" required></label>
<button>Masuk</button></form></div></div></body></html>
