BOOKHUB SHOPEE-STYLE SIMULATOR
=============================

This storefront reads the live `book` catalogue from the existing MySQL `bookhub` database through `api/books.php`. It does not seed or substitute sample inventory rows. If the database or catalogue is empty, the page shows an empty state.

SETUP
1. Start Apache and MySQL in XAMPP.
2. Keep this folder under `C:\xampp2\htdocs\bookhub-os\shopee-simulator`.
3. Confirm `config/db.php` uses the same `bookhub` database credentials as the central hub.
4. Open `http://localhost/bookhub-os/shopee-simulator/`.

ORDER SIMULATION
The checkout sends a customer-submitted order to Mockoon at `http://localhost:3000/api/orders`. Configure Mockoon to forward the payload and channel API key to `http://localhost/bookhub-os/api/v1/orders.php`. The central hub then validates the ISBNs and current stock in MySQL. This is an API simulation; the storefront itself does not insert orders into MySQL.

No `aurum.sql` file is required. Product IDs returned by the catalog API are the actual ISBN values from `book.ISBN`.
