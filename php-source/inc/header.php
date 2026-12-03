<?php /** @var string $title */ ?>
<!doctype html>
<html lang="<?= lang() === 'kz' ? 'kk' : lang() ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'Gulzar') ?> – Gulzar flower shop</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>
<header class="top">
  <a class="logo" href="index.php">✿ Gulzar</a>
  <span class="lang"><?php foreach (LANGS as $k => $v): ?><a href="?<?= e(http_build_query(array_merge($_GET, ['lang' => $k]))) ?>" class="<?= lang() === $k ? 'on' : '' ?>"><?= $v ?></a><?php endforeach; ?></span>
  <span class="links">
    <a class="hide-m" href="index.php"><?= t('catalogue') ?></a>
    <a class="hide-m" href="my_orders.php"><?= t('my_orders') ?></a>
    <?php if (customer()): ?><a class="hide-m" href="logout.php"><?= t('logout') ?></a><?php else: ?><a class="hide-m" href="login.php"><?= t('login') ?></a><?php endif; ?>
    <a href="cart.php">🛒 <?= t('cart') ?> (<?= cart_count() ?>)</a>
  </span>
</header>
<main>
<?php if ($fl = flash()): ?><div class="<?= $fl[1] === 'err' ? 'err' : 'ok' ?>"><?= e($fl[0]) ?></div><?php endif; ?>
