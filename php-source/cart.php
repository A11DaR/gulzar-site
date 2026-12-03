<?php
// Screen 4 – Cart and checkout. Validation follows Flowchart 1 "Placing an order" (DFD process 3.0)
require 'inc/functions.php';
$errors = [];
$methods = ['Kaspi Pay' => 'Kaspi Pay', 'Bank card' => 'Bank card', 'Kaspi transfer' => t('kaspi_tr')];
$today = new DateTime('today');
$maxDate = (clone $today)->modify('+' . MAX_DAYS_AHEAD . ' days');

function cart_items(): array {
    $c = cart();
    if (!$c) return [];
    $in = implode(',', array_fill(0, count($c), '?'));
    $st = db()->prepare("SELECT * FROM Bouquets WHERE BouquetID IN ($in)");
    $st->execute(array_keys($c));
    $rows = [];
    foreach ($st->fetchAll() as $b) { $b['qty'] = $c[$b['BouquetID']]; $rows[] = $b; }
    return $rows;
}
$form = ['date' => '', 'slot' => '', 'address' => customer()['address'] ?? '', 'rphone' => '', 'postcard' => '', 'method' => 'Kaspi Pay'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'remove') {
        unset($_SESSION['cart'][(int)$_POST['id']]);
        redirect('cart.php');
    }
    if ($action === 'checkout') {
        if (!customer()) { flash('Please log in or register to place the order.', 'err'); redirect('login.php?back=cart.php'); }
        // Input: DeliveryDate, TimeSlot, DeliveryAddress, RecipientPhone, PostcardText, Method
        $form = ['date' => $_POST['date'] ?? '', 'slot' => $_POST['slot'] ?? '', 'address' => trim($_POST['address'] ?? ''),
              'rphone' => clean_phone($_POST['rphone'] ?? ''), 'postcard' => trim($_POST['postcard'] ?? ''), 'method' => $_POST['method'] ?? ''];
        $items = cart_items();
        if (!$items) $errors[] = t('cart_empty');
        // Decision 1: IsAvailable = 1 ?
        foreach ($items as $b) {
            if (!$b['IsAvailable']) { $errors[] = 'Bouquet "' . $b['BouquetName'] . '" is not available. Please remove it from the cart.'; }
        }
        // Decision 2: DeliveryDate from today to today + 30 ?
        $d = DateTime::createFromFormat('!Y-m-d', $form['date']);
        if (!$d || $d < $today || $d > $maxDate) $errors[] = 'Choose another date: from today to ' . $maxDate->format('d.m.Y') . '.';
        if (!in_array($form['slot'], TIME_SLOTS, true)) $errors[] = 'Choose a time slot.';
        if (len($form['address']) < 5 || len($form['address']) > 100) $errors[] = 'Delivery address: 5–100 characters.';
        if (!valid_phone($form['rphone'])) $errors[] = 'Recipient phone: format +7XXXXXXXXXX.';
        if (len($form['postcard']) > 200) $errors[] = 'Postcard text: up to 200 characters.';
        if (!isset($methods[$form['method']])) $errors[] = 'Choose a payment method.';
        // Count orders for the chosen DeliveryDate and TimeSlot; Decision 3: orders in slot < 25 ?
        if (!$errors) {
            $st = db()->prepare("SELECT COUNT(*) FROM Orders WHERE DeliveryDate = ? AND TimeSlot = ? AND Status <> 'cancelled'");
            $st->execute([$form['date'], $form['slot']]);
            if ($st->fetchColumn() >= SLOT_LIMIT) $errors[] = 'Time slot ' . $form['slot'] . ' is full, choose another.';
        }
        if (!$errors) {
            // Calculate TotalPrice = Quantity × Price + delivery
            $total = DELIVERY_PRICE;
            foreach ($items as $b) $total += $b['qty'] * $b['Price'];
            // Save order in Orders with Status = "new" (and its items in OrderItems)
            $pdo = db(); $pdo->beginTransaction();
            $st = $pdo->prepare("INSERT INTO Orders (CustomerID, OrderDateTime, DeliveryDate, TimeSlot, DeliveryAddress, RecipientPhone, PostcardText, TotalPrice, Status) VALUES (?, NOW(), ?, ?, ?, ?, ?, ?, 'new')");
            $st->execute([customer()['id'], $form['date'], $form['slot'], $form['address'], $form['rphone'], $form['postcard'] === '' ? null : $form['postcard'], $total]);
            $orderId = (int)$pdo->lastInsertId();
            $st = $pdo->prepare('INSERT INTO OrderItems (OrderID, BouquetID, Quantity, ItemPrice) VALUES (?,?,?,?)');
            foreach ($items as $b) $st->execute([$orderId, $b['BouquetID'], $b['qty'], $b['Price']]);
            $pdo->prepare('UPDATE Customers SET SavedAddress = ? WHERE CustomerID = ?')->execute([$form['address'], customer()['id']]);
            $pdo->commit();
            $_SESSION['customer']['address'] = $form['address'];
            $_SESSION['cart'] = [];
            $_SESSION['paymethod'][$orderId] = $form['method'];
            redirect('pay.php?order=' . $orderId);
        }
    }
}
$items = cart_items();
$sum = 0; foreach ($items as $b) $sum += $b['qty'] * $b['Price'];
$title = t('cart_deliv');
include 'inc/header.php';
?>
<div class="box">
<h1><?= t('cart_deliv') ?></h1>
<?php foreach ($errors as $er): ?><div class="err"><?= e($er) ?></div><?php endforeach; ?>
<?php if (!$items): ?>
  <p><?= t('cart_empty') ?></p><a class="btn full pink" href="index.php"><?= t('back_cat') ?></a>
<?php else: ?>
  <?php foreach ($items as $b): ?>
  <div class="cart-line">
    <span><?= e($b['BouquetName']) ?> (<?= e($b['Size']) ?>) × <?= $b['qty'] ?><?= $b['IsAvailable'] ? '' : ' <b style="color:#a2445f">– ' . t('not_avail') . '</b>' ?></span>
    <span><b><?= money($b['qty'] * $b['Price']) ?></b>
      <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="action" value="remove"><input type="hidden" name="id" value="<?= $b['BouquetID'] ?>"><button class="btn sm pink" title="<?= t('remove') ?>">✕</button></form></span>
  </div>
  <?php endforeach; ?>
  <form method="post">
    <?= csrf_field() ?><input type="hidden" name="action" value="checkout">
    <div class="row">
      <div><label for="date"><?= t('deliv_date') ?> *</label><input type="date" id="date" name="date" required min="<?= $today->format('Y-m-d') ?>" max="<?= $maxDate->format('Y-m-d') ?>" value="<?= e($form['date']) ?>"></div>
      <div><label for="slot"><?= t('time_slot') ?> *</label><select id="slot" name="slot" required><option value="">—</option><?php foreach (TIME_SLOTS as $s): ?><option <?= $s === $form['slot'] ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select></div>
    </div>
    <label for="address"><?= t('address') ?> *</label><input type="text" id="address" name="address" required minlength="5" maxlength="100" value="<?= e($form['address']) ?>">
    <label for="rphone"><?= t('rec_phone') ?> *</label><input type="tel" id="rphone" name="rphone" required placeholder="+70000000000" value="<?= e($form['rphone']) ?>">
    <label for="postcard"><?= t('postcard') ?></label><textarea id="postcard" name="postcard" maxlength="200"><?= e($form['postcard']) ?></textarea>
    <label><?= t('pay_method') ?> *</label>
    <?php foreach ($methods as $k => $v): ?><label class="radio" style="font-weight:400"><input type="radio" name="method" value="<?= e($k) ?>" <?= $k === $form['method'] ? 'checked' : '' ?>><?= e($v) ?></label><?php endforeach; ?>
    <div class="totals"><span><?= t('delivery') ?> <?= money(DELIVERY_PRICE) ?></span><b class="pr"><?= t('total') ?>: <?= money($sum + DELIVERY_PRICE) ?></b></div>
    <button class="btn full" type="submit"><?= t('place_order') ?></button>
  </form>
<?php endif; ?>
</div>
<?php include 'inc/footer.php';
