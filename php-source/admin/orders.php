<?php
// Screen 7 – Orders for the chosen day (DFD process 6.0) and status update (DFD process 7.0)
require 'auth.php';
$me = require_staff();
$statuses = ['new', 'paid', 'ready', 'delivered', 'cancelled'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $id = (int)$_POST['id']; $new = $_POST['status'] ?? '';
    $allowed = $me['role'] === 'courier' ? ['delivered'] : $statuses;
    if (!in_array($new, $allowed, true)) { flash('This status is not allowed for your role.', 'err'); }
    else {
        $courier = ($_POST['courier'] ?? '') === '' ? null : (int)$_POST['courier'];
        if ($me['role'] === 'courier') {
            db()->prepare('UPDATE Orders SET Status = ? WHERE OrderID = ?')->execute([$new, $id]);
        } else {
            if ($courier !== null) {
                $c = db()->prepare("SELECT COUNT(*) FROM Staff WHERE StaffID = ? AND Role = 'courier'"); $c->execute([$courier]);
                if (!$c->fetchColumn()) $courier = null;
            }
            db()->prepare('UPDATE Orders SET Status = ?, StaffID = ? WHERE OrderID = ?')->execute([$new, $courier, $id]);
        }
        flash("Order №$id – status changed to \"$new\".");
    }
    redirect('orders.php?' . http_build_query(['date' => $_POST['date'] ?? '', 'status' => $_POST['fstatus'] ?? '']));
}
$date = $_GET['date'] ?? date('Y-m-d');
if (!DateTime::createFromFormat('!Y-m-d', $date)) $date = date('Y-m-d');
$fstatus = in_array($_GET['status'] ?? '', $statuses, true) ? $_GET['status'] : '';
$sql = 'SELECT o.*, s.StaffName, GROUP_CONCAT(CONCAT(b.BouquetName, " × ", i.Quantity) SEPARATOR ", ") AS Items
  FROM Orders o JOIN OrderItems i USING (OrderID) JOIN Bouquets b USING (BouquetID) LEFT JOIN Staff s ON s.StaffID = o.StaffID
  WHERE o.DeliveryDate = ?' . ($fstatus ? ' AND o.Status = ?' : '') . ' GROUP BY o.OrderID ORDER BY o.TimeSlot, o.OrderID';
$st = db()->prepare($sql); $st->execute($fstatus ? [$date, $fstatus] : [$date]);
$orders = $st->fetchAll();
$sum = db()->prepare("SELECT COUNT(*) n, SUM(Status='delivered') d, SUM(CASE WHEN Status IN ('paid','ready','delivered') THEN TotalPrice ELSE 0 END) inc FROM Orders WHERE DeliveryDate = ? AND Status <> 'cancelled'");
$sum->execute([$date]); $s = $sum->fetch();
$slots = db()->prepare("SELECT TimeSlot, COUNT(*) n FROM Orders WHERE DeliveryDate = ? AND Status <> 'cancelled' GROUP BY TimeSlot");
$slots->execute([$date]); $slotN = array_column($slots->fetchAll(), 'n', 'TimeSlot');
$busy = $slotN ? array_search(max($slotN), $slotN) : null;
$couriers = db()->query("SELECT StaffID, StaffName FROM Staff WHERE Role = 'courier'")->fetchAll();
admin_header('Orders', 'orders');
?>
<h1>Orders for <?= date('d.m.Y', strtotime($date)) ?></h1>
<form method="get" class="filter noprint" style="max-width:640px">
  <div><label for="date">Date</label><input type="date" id="date" name="date" value="<?= e($date) ?>"></div>
  <div><label for="fs">Status</label><select id="fs" name="status"><option value="">All</option><?php foreach ($statuses as $x): ?><option <?= $x === $fstatus ? 'selected' : '' ?>><?= $x ?></option><?php endforeach; ?></select></div>
  <div style="flex:0 0 auto"><button class="btn">Show orders</button></div>
  <div style="flex:0 0 auto"><button class="btn pink" type="button" onclick="window.print()">Print list</button></div>
</form>
<div>
  <span class="stat">Orders<b><?= (int)$s['n'] ?></b></span>
  <span class="stat">Delivered<b><?= (int)$s['d'] ?></b></span>
  <span class="stat">Income<b><?= money($s['inc'] ?? 0) ?></b></span>
  <?php if ($busy): ?><span class="stat">Busiest slot <?= e($busy) ?><b><?= $slotN[$busy] ?> / <?= SLOT_LIMIT ?><?= $slotN[$busy] >= SLOT_LIMIT ? ' full' : '' ?></b></span><?php endif; ?>
</div>
<?php if (!$orders): ?><p>No orders for this day.</p><?php else: ?>
<div style="overflow-x:auto"><table>
<tr><th>№</th><th>Time slot</th><th>Bouquet</th><th>Address</th><th>Recipient phone</th><th>Postcard</th><th>Total</th><th>Courier</th><th>Status</th><th class="noprint"></th></tr>
<?php foreach ($orders as $o): ?>
<?php $fid = 'f' . $o['OrderID']; ?>
<tr>
  <td><?= $o['OrderID'] ?></td><td><?= e($o['TimeSlot']) ?></td><td><?= e($o['Items']) ?></td><td><?= e($o['DeliveryAddress']) ?></td><td><?= e($o['RecipientPhone']) ?></td><td><?= e($o['PostcardText'] ?? '—') ?></td><td><?= money($o['TotalPrice']) ?></td>
  <td><?php if ($me['role'] === 'courier'): ?><?= e($o['StaffName'] ?? '—') ?><?php else: ?><select name="courier" form="<?= $fid ?>" style="padding:4px"><option value="">—</option><?php foreach ($couriers as $c): ?><option value="<?= $c['StaffID'] ?>" <?= $c['StaffID'] == $o['StaffID'] ? 'selected' : '' ?>><?= e($c['StaffName']) ?></option><?php endforeach; ?></select><?php endif; ?></td>
  <td><select name="status" form="<?= $fid ?>" style="padding:4px;min-width:100px"><?php foreach ($statuses as $x): ?><option <?= $x === $o['Status'] ? 'selected' : '' ?>><?= $x ?></option><?php endforeach; ?></select></td>
  <td class="noprint"><form id="<?= $fid ?>" method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $o['OrderID'] ?>"><input type="hidden" name="date" value="<?= e($date) ?>"><input type="hidden" name="fstatus" value="<?= e($fstatus) ?>"><button class="btn sm">Update</button></form></td>
</tr>
<?php endforeach; ?>
</table></div>
<?php endif; ?>
<?php admin_footer();
