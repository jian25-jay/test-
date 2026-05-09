# Event Reservation (XAMPP)

Simple PHP + MySQL reservation app for use with XAMPP.

Setup:

1. Copy the folder `event recervation` into XAMPP's `htdocs` directory (e.g. `C:\xampp\htdocs\`).
2. Start Apache and MySQL in the XAMPP control panel.
3. Open phpMyAdmin (`http://localhost/phpmyadmin`) and import `create_tables.sql`, or run from a shell:

```bash
mysql -u root < "create_tables.sql"
```

4. Open `http://localhost/event%20recervation/index.php` in your browser (note the space is URL-encoded).

Defaults assume MySQL user `root` with empty password. If you use different credentials, update `db.php`.

Next steps:
- Test making reservations via `Make a Reservation`.
- View reservations via `View Reservations`.
