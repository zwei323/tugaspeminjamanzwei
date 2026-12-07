<?php
require 'lib.php';
page_start('Log Aktivitas');
echo '<div class="card">';
table(q('SELECT l.*,u.username FROM log_aktivitas l LEFT JOIN users u USING(id_user) ORDER BY waktu DESC,id_log DESC LIMIT 200')->fetchAll(),
    ['waktu','username','aktivitas','keterangan']);
echo '</div>'; page_end();
