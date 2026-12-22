# Corner Shop

Small shop with PHP 8.4+, Laravel 13 and Blade. Catalog, basket, accounts, orders and an admin page. EUR, payment on receipt.

Run composer install, copy .env.example to .env, then:

```sh
php artisan key:generate
php -r "touch('database/database.sqlite');"
php artisan migrate
php artisan db:seed --class=DemoSeeder
php artisan shop:admin admin@example.test
php artisan serve --port=8082
```

The admin command asks for your password (10–64 characters). Open http://localhost:8082. Set SHOP_DEMO=true for the demo label. MySQL is also supported through DB_* settings in .env. Set APP_ENV=production, APP_DEBUG=false and SESSION_SECURE_COOKIE=true behind HTTPS. Point the web server at public/.

Tests: php artisan test. PHP extensions: GD, mbstring, fileinfo, OpenSSL and PDO SQLite or MySQL.
