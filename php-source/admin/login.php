<?php
// Staff login (checked against D5 Staff in DFD processes 5.0 and 7.0)
require 'auth.php';
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $st = db()->prepare('SELECT * FROM Staff WHERE Login = ?');
    $st->execute([trim($_POST['login'] ?? '')]);
    $s = $st->fetch();
    if ($s && password_verify($_POST['password'] ?? '', $s['PasswordHash'])) {
        session_regenerate_id(true);
        $_SESSION['staff'] = ['id' => $s['StaffID'], 'name' => $s['StaffName'], 'role' => $s['Role']];
        redirect('orders.php');
    }
    $err = 'Wrong login or password.';
}
admin_header('Log in', '');
?>
<div class="box"><h1>Staff login</h1>
<?php if ($err): ?><div class="err"><?= e($err) ?></div><?php endif; ?>
<form method="post"><?= csrf_field() ?>
<label for="login">Login</label><input type="text" id="login" name="login" required maxlength="20">
<label for="password">Password</label><input type="password" id="password" name="password" required>
<button class="btn full">Log in</button></form></div>
<?php admin_footer();
