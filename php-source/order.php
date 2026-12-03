<?php
// Screen 5 – Order confirmation (output)
require 'inc/functions.php';
if (!customer()) redirect('login.php');
$id = (int)($_GET['id'] ?? 0);
$st = db()->prepare('SELECT o.*, p.Method, p.PaymentStatus FROM Orders o LEFT JOIN Payments p USING (OrderID) WHERE o.OrderID = ? AND o.CustomerID = ?');
$st->execute([$id, customer()['id']]);
$o = $st->fetch();
if (!$o) { http_response_code(404); exit('Order not found'); }
$it = db()->prepare('SELECT i.*, b.BouquetName, b.Size FROM OrderItems i JOIN Bouquets b USING (BouquetID) WHERE OrderID = ?');
$it->execute([$id]);
$items = $it->fetchAll();
$steps = ['new', 'paid', 'ready', 'delivered'];
$pos = array_search($o['Status'], $steps);
$title = t('order_no') . ' ' . $id;
include 'inc/header.php';
?>
<div class="box">
<h1><?= $o['Status'] === 'cancelled' ? t('order_no') . ' ' . $id : t('thanks') . ' ✓' ?></h1>
<?php if ($o['Status'] === 'cancelled'): ?>
  <div class="err"><b><?= t('order_no') ?> <?= $id ?></b> – cancelled</div>
<?php else: ?>
  <div class="ok"><div style="font-weight:800;font-size:18px;color:var(--green)"><?= t('order_no') ?> <?= $id ?> <?= $o['PaymentStatus'] === 'confirmed' ? t('is_paid') : t('is_pending') ?></div>
  <div class="sub">Confirmation for <?= e(customer()['email']) ?></div></div>
<?php endif; ?>
<table>
  <tr><th><?= t('bouquet') ?></th><td><?php foreach ($items as $i): ?><?= e($i['BouquetName']) ?> (<?= e($i['Size']) ?>) × <?= $i['Quantity'] ?><br><?php endforeach; ?></td></tr>
  <tr><th><?= t('date') ?></th><td><?= date('d.m.Y', strtotime($o['DeliveryDate'])) ?></td></tr>
  <tr><th><?= t('time_slot') ?></th><td><?= e($o['TimeSlot']) ?></td></tr>
  <tr><th><?= t('address') ?></th><td><?= e($o['DeliveryAddress']) ?></td></tr>
  <tr><th><?= t('rec_phone') ?></th><td><?= e($o['RecipientPhone']) ?></td></tr>
  <tr><th>Postcard</th><td><?= e($o['PostcardText'] ?? '—') ?></td></tr>
  <tr><th><?= t('payment') ?></th><td><?= e(($o['Method'] ?? '—') . ' – ' . ($o['PaymentStatus'] ?? '—')) ?></td></tr>
  <tr><th><?= t('total') ?></th><td><b><?= money($o['TotalPrice']) ?></b></td></tr>
</table>
<label><?= t('status') ?></label>
<div class="status"><?php foreach ($steps as $k => $s): ?><span class="chip <?= $pos !== false && $k <= $pos ? 'on' : '' ?>"><?= $s ?></span><?php endforeach; ?></div>
<a class="btn full" href="my_orders.php"><?= t('my_orders') ?></a>
<a class="btn full pink" href="index.php"><?= t('back_cat') ?></a>
</div>
<?php include 'inc/footer.php';
