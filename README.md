# Claim Desk: AAMUSTED Lost and Found (PHP + MySQL + Arkesel SMS)

1. Install XAMPP/WAMP (PHP 8+, MySQL, cURL enabled). Copy this folder to `htdocs/lostfound`.
2. Import `database.sql` in phpMyAdmin.
3. Edit `config.php`: DB login, `BASE_URL`, your Arkesel API key and approved sender ID.
   `ARKESEL_SANDBOX=true` tests without sending; set it to `false` for real SMS.
4. Open http://localhost/lostfound. The FIRST account you register becomes the admin.
5. Automated test: `php tests/matcher_test.php`

SMS goes out on: registration, post approved/rejected, a matching item, a claim on your found item, and claim approved/rejected.
