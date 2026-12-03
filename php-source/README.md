# Website for the flower shop "Gulzar"

Computer Science project (Unit 11.2B). Client part: HTML, CSS, JavaScript. Server part: PHP 8. Database: MySQL / MariaDB.

## How to run on your computer (XAMPP)

1. Install XAMPP 8.2 (https://www.apachefriends.org) and start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Copy the folder `gulzar` to `C:\xampp\htdocs\`.
3. Open http://localhost/phpmyadmin, go to the **Import** tab, choose the file `gulzar/database.sql` and press **Import**.
   The script creates the database `gulzar` with 7 tables and test data.
4. Open the website: http://localhost/gulzar/
5. Admin panel: http://localhost/gulzar/admin/

If MySQL has a password for `root`, write it in `config.php` (DB_PASS).

## Accounts
Register a customer through the site. Create staff accounts with generated password hashes in a local database. No personal test records or passwords are shipped.

## Files

| File | What it does | Design reference |
|---|---|---|
| database.sql | Creates tables, keys, CHECK rules, test data | ERD 3.4, Data Dictionary 3.5 |
| index.php | Catalogue, search by occasion and price | Screen 1, DFD 2.0 |
| bouquet.php | Bouquet details, add to cart | Screen 2 |
| login.php | Customer log in / registration | Screen 3, DFD 1.0 |
| cart.php | Cart and checkout, order validation | Screen 4, Flowchart 1, DFD 3.0 |
| pay.php | Payment (Kaspi in test mode), 3 attempts | Flowchart 2, DFD 4.0 |
| order.php | Order confirmation | Screen 5 |
| my_orders.php | Customer's orders and status | DFD 7.0 (output) |
| admin/orders.php | Orders for the day, income, status update | Screen 7, DFD 6.0 and 7.0 |
| admin/bouquet_form.php | Add / edit / delete bouquet, validation | Screen 6, Flowchart 3, DFD 5.0 |
| admin/bouquets.php | List of bouquets | DFD 5.0 |
| config.php | Settings: database, slot limit 25, delivery 1 500 ₸ | — |
| inc/lang.php | Interface in English, Russian and Kazakh | Objective 8 |

Kaspi Pay works in **test mode**: real online payment needs a contract between the shop and Kaspi Bank.
