<?php
// Screen 6 – Add / edit bouquet. Validation follows Flowchart 3 "Adding a new bouquet" (DFD process 5.0)
require 'auth.php';
require_staff(['owner', 'florist']);
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$b = ['BouquetName' => '', 'Price' => '', 'Size' => 'M', 'OccasionID' => 1, 'Composition' => '', 'IsAvailable' => 1];
if ($id) {
    $st = db()->prepare('SELECT * FROM Bouquets WHERE BouquetID = ?'); $st->execute([$id]);
    $b = $st->fetch() ?: exit('Bouquet not found');
}
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (($_POST['action'] ?? '') === 'delete' && $id) {
        $c = db()->prepare('SELECT COUNT(*) FROM OrderItems WHERE BouquetID = ?'); $c->execute([$id]);
        if ($c->fetchColumn() > 0) { flash('This bouquet is in orders, so it cannot be deleted. Mark it "not available" instead.', 'err'); redirect("bouquet_form.php?id=$id"); }
        db()->prepare('DELETE FROM Bouquets WHERE BouquetID = ?')->execute([$id]);
        flash('Bouquet deleted.'); redirect('bouquets.php');
    }
    // Input: BouquetName, Price, Size, Occasion, Composition
    $b['BouquetName'] = trim($_POST['name'] ?? ''); $b['Price'] = trim($_POST['price'] ?? '');
    $b['Size'] = $_POST['size'] ?? ''; $b['OccasionID'] = (int)($_POST['occasion'] ?? 0);
    $b['Composition'] = trim($_POST['composition'] ?? ''); $b['IsAvailable'] = isset($_POST['available']) ? 1 : 0;
    // Decision 1: all required fields filled?
    if ($b['BouquetName'] === '' || $b['Price'] === '' || $b['Composition'] === '') $errors[] = 'Fill in all required fields.';
    elseif (len($b['BouquetName']) < 3 || len($b['BouquetName']) > 50) $errors[] = 'Bouquet name: 3–50 characters.';
    elseif (len($b['Composition']) > 255) $errors[] = 'Composition: up to 255 characters.';
    // Decision 2: 1 000 ≤ Price ≤ 300 000 ?
    elseif (!ctype_digit($b['Price']) || (int)$b['Price'] < 1000 || (int)$b['Price'] > 300000) $errors[] = 'Price must be 1 000 – 300 000 ₸ (whole number).';
    else {
        // Decision 3: size is S, M or L and the occasion exists?
        $o = db()->prepare('SELECT COUNT(*) FROM Occasions WHERE OccasionID = ?'); $o->execute([$b['OccasionID']]);
        if (!in_array($b['Size'], ['S', 'M', 'L'], true) || !$o->fetchColumn()) $errors[] = 'Choose the size and the occasion from the list.';
    }
    if (!$errors) {
        $vals = [$b['OccasionID'], $b['BouquetName'], (int)$b['Price'], $b['Size'], $b['Composition'], $b['IsAvailable']];
        if ($id) {
            db()->prepare('UPDATE Bouquets SET OccasionID=?, BouquetName=?, Price=?, Size=?, Composition=?, IsAvailable=? WHERE BouquetID=?')->execute([...$vals, $id]);
            flash('Bouquet "' . $b['BouquetName'] . '" saved.');
        } else {
            // Insert record into Bouquets (IsAvailable = 1 by default)
            db()->prepare('INSERT INTO Bouquets (OccasionID, BouquetName, Price, Size, Composition, IsAvailable) VALUES (?,?,?,?,?,?)')->execute($vals);
            flash('Bouquet added: "' . $b['BouquetName'] . '".');
        }
        redirect('bouquets.php');
    }
}
admin_header($id ? 'Edit bouquet' : 'Add bouquet', 'bouquets');
?>
<h1><?= $id ? 'Edit bouquet' : 'Add new bouquet' ?></h1>
<?php foreach ($errors as $er): ?><div class="err"><?= e($er) ?></div><?php endforeach; ?>
<form method="post" novalidate>
<?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
<div style="display:flex;gap:24px;flex-wrap:wrap">
 <div style="flex:1;min-width:280px">
  <label for="name">Bouquet name * (3–50 characters)</label><input type="text" id="name" name="name" maxlength="50" value="<?= e($b['BouquetName']) ?>">
  <div class="row">
   <div><label for="price">Price, ₸ * (1 000 – 300 000)</label><input type="number" id="price" name="price" min="1000" max="300000" step="1" value="<?= e($b['Price']) ?>"></div>
   <div><label for="size">Size *</label><select id="size" name="size"><?php foreach (['S', 'M', 'L'] as $s): ?><option <?= $s === $b['Size'] ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select></div>
   <div><label for="occasion">Occasion *</label><select id="occasion" name="occasion"><?php foreach (occasions() as $o): ?><option value="<?= $o['OccasionID'] ?>" <?= $o['OccasionID'] == $b['OccasionID'] ? 'selected' : '' ?>><?= e($o['OccasionName']) ?></option><?php endforeach; ?></select></div>
  </div>
  <label for="composition">Composition * (up to 255 characters)</label><textarea id="composition" name="composition" maxlength="255"><?= e($b['Composition']) ?></textarea>
  <label>Availability</label><label class="radio" style="font-weight:400"><input type="checkbox" name="available" <?= $b['IsAvailable'] ? 'checked' : '' ?>> Available for order</label>
 </div>
</div>
<div style="margin-top:16px;display:flex;gap:10px;flex-wrap:wrap">
  <button class="btn" name="action" value="save">Save bouquet</button>
  <a class="btn pink" href="bouquets.php">Cancel</a>
  <?php if ($id): ?><button class="btn red" name="action" value="delete">Delete</button><?php endif; ?>
</div>
</form>
<?php admin_footer();
