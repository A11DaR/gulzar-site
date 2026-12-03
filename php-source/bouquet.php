<?php
// Screen 2 – Bouquet details, add to cart
require 'inc/functions.php';
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$st = db()->prepare('SELECT b.*, o.OccasionName FROM Bouquets b JOIN Occasions o USING (OccasionID) WHERE BouquetID = ?');
$st->execute([$id]);
$b = $st->fetch();
if (!$b) { http_response_code(404); exit('Bouquet not found'); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $q = (int)($_POST['qty'] ?? 1);
    if (!$b['IsAvailable']) { flash('This bouquet is not available now.', 'err'); redirect("bouquet.php?id=$id"); }
    if ($q < 1 || $q > 10) { flash('Quantity must be from 1 to 10.', 'err'); redirect("bouquet.php?id=$id"); }
    $_SESSION['cart'][$id] = min(10, ($_SESSION['cart'][$id] ?? 0) + $q);
    flash($b['BouquetName'] . ' – added to cart.');
    redirect('cart.php');
}
$title = $b['BouquetName'];
include 'inc/header.php';
?>
<h1><?= e($b['BouquetName']) ?></h1>
<div>
  <form method="post" class="box">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
    <div style="display:flex;justify-content:space-between;align-items:center">
      <span class="pr" style="font-size:24px"><?= money($b['Price']) ?></span>
      <span class="chip <?= $b['IsAvailable'] ? 'on' : '' ?>"><?= $b['IsAvailable'] ? t('available') : t('not_avail') ?></span>
    </div>
    <label><?= t('occasion') ?></label><div><?= e($b['OccasionName']) ?></div>
    <label><?= t('composition') ?></label><div><?= e($b['Composition']) ?></div>
    <label><?= t('size') ?></label>
    <div class="chips"><?php foreach (['S', 'M', 'L'] as $s): ?><span class="chip <?= $s === $b['Size'] ? 'on' : '' ?>"><?= $s ?></span><?php endforeach; ?></div>
    <label for="qty"><?= t('quantity') ?></label>
    <div data-qty style="display:flex;gap:8px;align-items:center">
      <button class="btn sm pink" data-d="-1">−</button>
      <input type="number" id="qty" name="qty" value="1" min="1" max="10" style="width:70px;text-align:center">
      <button class="btn sm pink" data-d="1">+</button>
    </div>
    <button class="btn full" type="submit" <?= $b['IsAvailable'] ? '' : 'disabled' ?>><?= t('add_cart') ?></button>
    <a class="btn full pink" href="index.php">← <?= t('back_cat') ?></a>
  </form>
</div>
<?php include 'inc/footer.php';
