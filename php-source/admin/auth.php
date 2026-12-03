<?php
require __DIR__ . '/../inc/functions.php';
// Only logged-in staff can open admin pages; $roles = who may open the page
function require_staff(array $roles = ['owner', 'florist', 'courier']): array {
    $s = staff();
    if (!$s) redirect('login.php');
    if (!in_array($s['role'], $roles, true)) { flash('You do not have access to this page.', 'err'); redirect('orders.php'); }
    return $s;
}
function admin_header(string $title, string $active): void {
    $s = staff(); ?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> – Gulzar admin</title><link rel="stylesheet" href="../css/style.css"></head><body>
<header class="top"><span class="logo">✿ Gulzar · Admin panel</span>
<?php if ($s): ?><span class="links"><?= e($s['name']) ?> (<?= e($s['role']) ?>) · <a href="logout.php"><u>Log out</u></a></span><?php endif; ?></header>
<div class="admin">
<?php if ($s): ?><nav class="side">
  <a href="orders.php" class="<?= $active === 'orders' ? 'on' : '' ?>">Orders for the day</a>
  <?php if ($s['role'] !== 'courier'): ?><a href="bouquets.php" class="<?= $active === 'bouquets' ? 'on' : '' ?>">Bouquets</a><?php endif; ?>
  <a href="../index.php">Open website ↗</a>
</nav><?php endif; ?>
<main>
<?php if ($fl = flash()): ?><div class="<?= $fl[1] === 'err' ? 'err' : 'ok' ?>"><?= e($fl[0]) ?></div><?php endif;
}
function admin_footer(): void { echo '</main></div><script src="../js/app.js"></script></body></html>'; }
