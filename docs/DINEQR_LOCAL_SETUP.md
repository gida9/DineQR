
# DineQR Local Development

Requirements:
- PHP and Composer.
- Laravel project dependencies.
- MariaDB/MySQL.
- Node.js for JavaScript validation.

Use a dedicated local database named dineqr.

Never reuse production credentials or production data.

Copy .env.example to .env for a fresh installation, configure
the dedicated database, generate APP_KEY, then run migrations.

Run:
    php artisan storage:link
    php artisan serve --host=127.0.0.1 --port=8091

Tests must use SQLite :memory: and the testing environment.

QR codes generated with localhost cannot be opened from a
different physical device without an accessible application URL.

Never publish .env, database dumps, logs, live access links,
restaurant customer information or payment credentials.
