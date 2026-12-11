# BookHub OS

BookHub OS reads the existing MySQL `bookhub` database directly. It does not create demo users, books, orders, or other sample rows. The application uses the existing `users`, `book`, `apiconfiguration`, `orders`, `orderitems`, `stockmovements`, and `conflictlogs` tables.

## Run with XAMPP

1. Keep the existing project in `C:\xampp2\htdocs\bookhub-os`.
2. Start Apache and MySQL in XAMPP.
<<<<<<< HEAD
3. Import bookhub.sql into phpMyAdmin to get the database.
4. Confirm `config/db.php` points to the existing `bookhub` database and has the correct database credentials.
5. Open `http://localhost/bookhub-os/` and sign in with an account that already exists in `bookhub.users`.
Example 
Username : Admin
Password : Admin@123
6. Download Mockoon to test the API function and import the shopee.json,lazada.json in the API folder into Mockoon.
=======
3. Confirm `config/db.php` points to the existing `bookhub` database and has the correct database credentials.
4. For an existing database, run the one-time migration at migrations/20261212_add_book_active_status.sql in phpMyAdmin. Existing books remain active after migration.
5. Open `http://localhost/bookhub-os/` and sign in with an account that already exists in `bookhub.users`.

Do not import `schema.sql` over the populated database. It is only a no-seed reference for provisioning a new, empty `bookhub` database. It contains no `INSERT` statements.
>>>>>>> 56ed81c7c7e000e5484ea8707cafdf9def1439e6

## Roles and data

- Admin and owner accounts can edit book details and archive or restore books. ISBN values cannot be changed because order and stock history reference them.
- Dropped books are archived instead of physically deleted. Their history remains in the database, while archived books are hidden from simulator catalogues and rejected in new orders.

- Staff can use the live inventory, stock movement, order, and conflict records.
- Admin/owner accounts can also access reports and channel settings.
- The book catalogue, dashboards, order queue, reports, and stock history are read from MySQL. Empty tables display empty states; the app does not invent placeholder records.
- When an existing account next signs in with a legacy plaintext password, the app upgrades that password to a PHP password hash in the same `users` row.

## Simulated marketplace orders

Shopee/Lazada connectivity is simulated through Mockoon. Configure the channel and API key in the admin settings, then configure Mockoon to forward order webhooks to:

`http://localhost/bookhub-os/api/v1/orders.php`

The callback must include `X-API-Key` with the configured channel key. The receiver uses an InnoDB transaction and `SELECT ... FOR UPDATE` against the live `book` row, aggregates repeated ISBN lines, prevents stock from going below zero, and records insufficient-stock orders in the live order/conflict tables. Duplicate platform references are protected by the existing unique key `(configID, externalOrderRef)`.

The hub can update its own order status and return stock on cancellation. It does not send cancellation/refund actions to Shopee or Lazada; those must be handled on the marketplace.

## Safety notes

- Channel API keys are stored as password hashes. Existing plaintext keys are accepted for one successful webhook, then upgraded to a hash. Re-enter the original key in Mockoon if a key is rotated.
- Do not expose API keys in screenshots or commit them to source control.
<<<<<<< HEAD
- Settings test requests are limited to local Mockoon addresses on ports 3000–3999.
=======
- Settings test requests are limited to local Mockoon addresses on ports 3000–3999.
- `schema.sql` is a reference only. No database migration or data insertion is performed by these code changes.
>>>>>>> 56ed81c7c7e000e5484ea8707cafdf9def1439e6
