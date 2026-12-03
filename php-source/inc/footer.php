</main>
<nav class="nav">
  <a href="index.php"><?= t('catalogue') ?></a>
  <a href="cart.php"><?= t('cart') ?></a>
  <a href="my_orders.php"><?= t('my_orders') ?></a>
  <a href="<?= customer() ? 'logout.php' : 'login.php' ?>"><?= customer() ? t('logout') : t('profile') ?></a>
</nav>
<script src="js/app.js"></script>
</body>
</html>
