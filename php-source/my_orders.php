<?php
// Customer's previous orders and their status (objective 3, DFD process 7.0 output)
require 'inc/functions.php';
if (!customer()) redirect('login.php?back=my_orders.php');
$st = db()->prepare('SELECT o.*, GROUP_CONCAT(CONCAT(b.BouquetName, " × ", i.Quantity) SEPARATOR ", ") AS Items
  FROM Orders o JOIN OrderItems i USING (OrderID) JOIN Bouquets b USING (BouquetID)
  WHERE o.CustomerID = ? GROUP BY o.OrderID ORDER BY o.OrderDateTime DESC');
$st->execute([customer()['id']]);
$orders = $st->fetchAll();
$title = t('my_orders');
include 'inc/header.php';
?>
<h1><?= t('my_orders') ?></h1>
<p class="sub" style="margin-bottom:10px"><?= e(customer()['name']) ?> · <?= e(customer()['phone']) ?></p>
<?php if (!$orders): ?><p><?= t('no_orders') ?></p><?php else: ?>
<table>
  <tr><th>№</th><th><?= t('bouquet') ?></th><th><?= t('date') ?></th><th><?= t('time_slot') ?></th><th><?= t('total') ?></th><th>Status</th></tr>
  <?php foreach ($orders as $o): ?>
  <tr><td><a href="order.php?id=<?= $o['OrderID'] ?>"><?= $o['OrderID'] ?></a></td><td><?= e($o['Items']) ?></td><td><?= date('d.m.Y', strtotime($o['DeliveryDate'])) ?></td><td><?= e($o['TimeSlot']) ?></td><td><?= money($o['TotalPrice']) ?></td><td><b><?= e($o['Status']) ?></b></td></tr>
  <?php endforeach; ?>
</table>
<?php endif; ?>
<?php include 'inc/footer.php';
