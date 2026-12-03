<?php
// Screen 1 – Catalogue with search by occasion and price (DFD process 2.0)
require 'inc/functions.php';
$occ = (int)($_GET['occ'] ?? 0);
$ranges = ['' => t('any_price'), '0-10000' => 'до / up to 10 000', '10000-20000' => '10 000 – 20 000', '20000-30000' => '20 000 – 30 000', '30000-300000' => '30 000 +'];
$price = $_GET['price'] ?? '';
if (!isset($ranges[$price])) $price = '';
$sql = 'SELECT * FROM Bouquets WHERE 1';
$p = [];
if ($occ > 0) { $sql .= ' AND OccasionID = ?'; $p[] = $occ; }
if ($price !== '') { [$a, $b] = explode('-', $price); $sql .= ' AND Price BETWEEN ? AND ?'; $p[] = (int)$a; $p[] = (int)$b; }
$sql .= ' ORDER BY IsAvailable DESC, Price';
$st = db()->prepare($sql); $st->execute($p);
$bouquets = $st->fetchAll();
$title = t('bouquets');
include 'inc/header.php';
?>
<h1><?= t('bouquets') ?></h1>
<form method="get" class="noprint">
  <label><?= t('occasion') ?></label>
  <div class="chips">
    <a class="chip <?= $occ === 0 ? 'on' : '' ?>" href="?occ=0&price=<?= e($price) ?>"><?= t('all') ?></a>
    <?php foreach (occasions() as $o): ?>
      <a class="chip <?= $occ === (int)$o['OccasionID'] ? 'on' : '' ?>" href="?occ=<?= $o['OccasionID'] ?>&price=<?= e($price) ?>"><?= e($o['OccasionName']) ?></a>
    <?php endforeach; ?>
  </div>
  <input type="hidden" name="occ" value="<?= $occ ?>">
  <div class="filter">
    <div><label for="price"><?= t('price') ?></label>
      <select name="price" id="price"><?php foreach ($ranges as $k => $v): ?><option value="<?= e($k) ?>" <?= $k === $price ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
    <div style="flex:0 0 auto"><button class="btn" type="submit"><?= t('search') ?></button></div>
  </div>
</form>
<?php if (!$bouquets): ?><p>Nothing found. Try another filter.</p><?php endif; ?>
<div class="grid">
<?php foreach ($bouquets as $b): ?>
  <div class="card">
    <div class="inf">
      <div><div class="nm"><?= e($b['BouquetName']) ?></div><div class="sub"><?= t('size') ?> <?= e($b['Size']) ?> · <?= e(mb_strimwidth($b['Composition'], 0, 34, '…')) ?></div></div>
      <div style="text-align:right"><div class="pr"><?= money($b['Price']) ?></div>
        <?php if ($b['IsAvailable']): ?><a class="btn sm" href="bouquet.php?id=<?= $b['BouquetID'] ?>"><?= t('view') ?></a>
        <?php else: ?><span class="btn sm na"><?= t('not_avail') ?></span><?php endif; ?>
      </div>
    </div>
  </div>
<?php endforeach; ?>
</div>
<?php include 'inc/footer.php';
