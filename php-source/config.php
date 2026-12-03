<?php
// Database connection settings (XAMPP default: user "root" without password)
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'gulzar');
define('DB_USER', 'root');
define('DB_PASS', '');

define('DELIVERY_PRICE', 1500);   // delivery cost in tenge
define('SLOT_LIMIT', 25);         // maximum orders in one time slot (client's requirement)
define('MAX_DAYS_AHEAD', 30);     // delivery date: from today to today + 30 days
define('MAX_PAY_ATTEMPTS', 3);    // payment attempts before the order is cancelled
const TIME_SLOTS = ['09:00-11:00','11:00-13:00','13:00-15:00','15:00-17:00','17:00-19:00','19:00-21:00'];
