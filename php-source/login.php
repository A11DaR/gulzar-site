<?php
// Screen 3 – Log in / Register (DFD process 1.0)
require 'inc/functions.php';
$errors = [];
$back = $_GET['back'] ?? $_POST['back'] ?? 'index.php';
if (!preg_match('/^[a-z_]+\.php$/', $back)) $back = 'index.php';
$old = ['name' => '', 'email' => '', 'phone' => '', 'rphone' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (($_POST['action'] ?? '') === 'login') {
        $phone = clean_phone($_POST['phone'] ?? '');
        $old['phone'] = $phone;
        $st = db()->prepare('SELECT * FROM Customers WHERE Phone = ?');
        $st->execute([$phone]);
        $c = $st->fetch();
        if ($c && password_verify($_POST['password'] ?? '', $c['PasswordHash'])) {
            session_regenerate_id(true);
            $_SESSION['customer'] = ['id' => $c['CustomerID'], 'name' => $c['FullName'], 'address' => $c['SavedAddress'], 'phone' => $c['Phone'], 'email' => $c['Email']];
            redirect($back);
        }
        $errors[] = 'Wrong phone number or password.';
    } else {
        $name = trim($_POST['name'] ?? ''); $email = trim($_POST['email'] ?? '');
        $phone = clean_phone($_POST['rphone'] ?? ''); $pass = $_POST['rpassword'] ?? '';
        $old = ['name' => $name, 'email' => $email, 'phone' => '', 'rphone' => $phone];
        if (!valid_name($name)) $errors[] = 'Full name: 2–50 letters, spaces or "-".';
        if (!valid_phone($phone)) $errors[] = 'Phone: format +7XXXXXXXXXX.';
        if (!valid_email($email)) $errors[] = 'E-mail is not correct.';
        if (!valid_password($pass)) $errors[] = 'Password: 8–20 characters with at least one digit.';
        if (!$errors) {
            $st = db()->prepare('SELECT COUNT(*) FROM Customers WHERE Phone = ? OR Email = ?');
            $st->execute([$phone, $email]);
            if ($st->fetchColumn() > 0) $errors[] = 'A customer with this phone or e-mail already exists.';
        }
        if (!$errors) {
            $st = db()->prepare('INSERT INTO Customers (FullName, Phone, Email, PasswordHash, RegDate) VALUES (?,?,?,?,CURDATE())');
            $st->execute([$name, $phone, $email, password_hash($pass, PASSWORD_BCRYPT)]);
            session_regenerate_id(true);
            $_SESSION['customer'] = ['id' => (int)db()->lastInsertId(), 'name' => $name, 'address' => null, 'phone' => $phone, 'email' => $email];
            flash('Registration is complete. Welcome, ' . $name . '!');
            redirect($back);
        }
    }
}
$title = t('login');
include 'inc/header.php';
?>
<div class="box">
<h1><?= t('log_to_order') ?></h1>
<?php foreach ($errors as $er): ?><div class="err"><?= e($er) ?></div><?php endforeach; ?>
<form method="post">
  <?= csrf_field() ?><input type="hidden" name="action" value="login"><input type="hidden" name="back" value="<?= e($back) ?>">
  <label for="phone"><?= t('phone') ?> *</label><input type="tel" id="phone" name="phone" required placeholder="+70000000000" value="<?= e($old['phone']) ?>">
  <label for="password"><?= t('password') ?> *</label><input type="password" id="password" name="password" required>
  <button class="btn full" type="submit"><?= t('login') ?></button>
</form>
<div style="border-top:1px dashed #ccc;margin:20px 0 6px"></div>
<h2><?= t('new_cust') ?></h2>
<form method="post">
  <?= csrf_field() ?><input type="hidden" name="action" value="register"><input type="hidden" name="back" value="<?= e($back) ?>">
  <label for="name"><?= t('full_name') ?> *</label><input type="text" id="name" name="name" required maxlength="50" placeholder="Aliya Bekova" value="<?= e($old['name']) ?>">
  <label for="rphone"><?= t('phone') ?> *</label><input type="tel" id="rphone" name="rphone" required placeholder="+70000000000" value="<?= e($old['rphone']) ?>">
  <label for="email"><?= t('email') ?> *</label><input type="email" id="email" name="email" required maxlength="50" placeholder="name@mail.kz" value="<?= e($old['email']) ?>">
  <label for="rpassword"><?= t('password') ?> * (<?= t('pass_rule') ?>)</label><input type="password" id="rpassword" name="rpassword" required minlength="8" maxlength="20">
  <button class="btn full pink" type="submit"><?= t('register') ?></button>
</form>
</div>
<?php include 'inc/footer.php';
