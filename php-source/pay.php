<?php
// Payment – follows Flowchart 2 "Paying for an order" (DFD process 4.0).
// Kaspi Pay needs a contract with the bank, so here the answer of Kaspi is simulated (TEST MODE).
require 'inc/functions.php';
if (!customer()) redirect('login.php');
$id = (int)($_GET['order'] ?? $_POST['order'] ?? 0);
$st = db()->prepare('SELECT * FROM Orders WHERE OrderID = ? AND CustomerID = ?');
$st->execute([$id, customer()['id']]);
$o = $st->fetch();
if (!$o) { http_response_code(404); exit('Order not found'); }
if ($o['Status'] !== 'new') redirect('order.php?id=' . $id);
$method = $_SESSION['paymethod'][$id] ?? 'Kaspi Pay';
$_SESSION['attempts'][$id] = $_SESSION['attempts'][$id] ?? 0;   // Attempts = 0

function save_payment(int $id, string $method, int $amount, string $status): void {
    $paid = $status === 'confirmed' ? date('Y-m-d H:i:s') : null;
    $st = db()->prepare('INSERT INTO Payments (OrderID, Method, Amount, PaymentStatus, PaidAt) VALUES (?,?,?,?,?)
                         ON DUPLICATE KEY UPDATE Method = VALUES(Method), PaymentStatus = VALUES(PaymentStatus), PaidAt = VALUES(PaidAt)');
    $st->execute([$id, $method, $amount, $status, $paid]);
}
// Decision: Method = "Kaspi transfer" ?
if ($method === 'Kaspi transfer') {
    save_payment($id, $method, $o['TotalPrice'], 'pending');
    redirect('order.php?id=' . $id);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $_SESSION['attempts'][$id]++;                                 // Attempts = Attempts + 1
    $result = ($_POST['result'] ?? '') === 'success' ? 'success' : 'failed';   // Input: payment result from Kaspi
    if ($result === 'success') {
        save_payment($id, $method, $o['TotalPrice'], 'confirmed');
        db()->prepare("UPDATE Orders SET Status = 'paid' WHERE OrderID = ?")->execute([$id]);
        redirect('order.php?id=' . $id);
    }
    if ($_SESSION['attempts'][$id] < MAX_PAY_ATTEMPTS) {
        flash('Payment failed, try again. Attempt ' . $_SESSION['attempts'][$id] . ' of ' . MAX_PAY_ATTEMPTS . '.', 'err');
        redirect('pay.php?order=' . $id);
    }
    save_payment($id, $method, $o['TotalPrice'], 'failed');
    db()->prepare("UPDATE Orders SET Status = 'cancelled' WHERE OrderID = ?")->execute([$id]);
    flash('Payment failed 3 times. The order is cancelled.', 'err');
    redirect('order.php?id=' . $id);
}
$title = 'Payment';
include 'inc/header.php';
?>
<div class="box">
<h1><?= e($method) ?></h1>
<div class="ok"><b><?= t('order_no') ?> <?= $id ?></b><br><?= t('total') ?>: <b class="pr"><?= money($o['TotalPrice']) ?></b></div>
<p style="font-size:13px;color:#666;margin:10px 0">TEST MODE: the connection to <?= e($method) ?> is simulated until the shop signs the contract with Kaspi Bank. Choose the answer of the payment system:</p>
<form method="post">
  <?= csrf_field() ?><input type="hidden" name="order" value="<?= $id ?>">
  <button class="btn full" name="result" value="success">Pay <?= money($o['TotalPrice']) ?> (successful payment)</button>
  <button class="btn full red" name="result" value="failed">Simulate failed payment</button>
</form>
<p class="note">Attempts used: <?= $_SESSION['attempts'][$id] ?> / <?= MAX_PAY_ATTEMPTS ?></p>
</div>
<?php include 'inc/footer.php';
