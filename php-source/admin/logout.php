<?php
require 'auth.php';
unset($_SESSION['staff']);
redirect('login.php');
