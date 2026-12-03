<?php
// List of bouquets for the owner and florists (DFD process 5.0)
require 'auth.php';
require_staff(['owner', 'florist']);
$rows = db()->query('SELECT b.*, o.OccasionName FROM Bouquets b JOIN Occasions o USING (OccasionID) ORDER BY BouquetID')->fetchAll();
admin_header('Bouquets', 'bouquets');
?>
<h1>Bouquets</h1>
<a class="btn" href="bouquet_form.php" style="margin-bottom:12px">+ Add new bouquet</a>
<div style="overflow-x:auto"><table>
<tr><th>ID</th><th>Name</th><th>Occasion</th><th>Size</th><th>Price</th><th>Available</th><th></th></tr>
<?php foreach ($rows as $b): ?>
<tr><td><?= $b['BouquetID'] ?></td><td><?= e($b['BouquetName']) ?></td><td><?= e($b['OccasionName']) ?></td><td><?= e($b['Size']) ?></td><td><?= money($b['Price']) ?></td><td><?= $b['IsAvailable'] ? 'yes' : '<b style="color:#a2445f">no</b>' ?></td><td><a class="btn sm" href="bouquet_form.php?id=<?= $b['BouquetID'] ?>">Edit</a></td></tr>
<?php endforeach; ?>
</table></div>
<?php admin_footer();
