Staging

<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

You may also try the [Laravel Bootcamp](https://bootcamp.laravel.com), where you will be guided through building a modern Laravel application from scratch.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

---

## Staging Deployment (GoDaddy VPS)
If Apache error log shows Permission denied or ownership issues:
```bash
chown -R blindsmarketco:blindsmarketco /home/blindsmarketco/public_html/stage
chmod 755 /home/blindsmarketco/public_html/stage /home/blindsmarketco/public_html/stage/public
chmod 644 /home/blindsmarketco/public_html/stage/public/index.php /home/blindsmarketco/public_html/stage/public/.htaccess
chmod -R 775 /home/blindsmarketco/public_html/stage/storage /home/blindsmarketco/public_html/stage/bootstrap/cache
```

After pushing changes from local to Git, SSH into the production directory on the GoDaddy VPS and run:

```bash
git pull origin staging

php artisan down
git pull origin main
mkdir -p storage/framework/views storage/framework/cache/data storage/framework/sessions storage/logs bootstrap/cache
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize:clear
php artisan config:cache
php artisan view:cache
php artisan queue:restart
php artisan up
```

> **Notes:**
> - Do **not** run `php artisan route:cache` until the duplicate `cart` / `cart.add` route names in `routes/web.php` are deduplicated; `optimize:clear` clears stale route caches so Laravel loads `routes/web.php` directly.
> - If running commands as `root` while the web server uses another user (e.g. `www-data`, `apache`, or a cPanel user), ensure `storage/` and `bootstrap/cache/` remain writable by that user.

### Required `.env` Keys (Mail/Resend, Stripe, Queue & Decora SFTP)

```dotenv
QUEUE_CONNECTION=database

MAIL_MAILER=resend
RESEND_KEY=re_...
MAIL_FROM_ADDRESS=info@blindsmarket.co.uk
MAIL_FROM_NAME="Blinds Market"

STRIPE_KEY=pk_...
STRIPE_SECRET=sk_...

SFTP_DECORA_HOST=sftp.decora.co.uk
SFTP_DECORA_PORT=22
SFTP_DECORA_USERNAME=EASY02
SFTP_DECORA_PASSWORD="your-sftp-password"
# Live Decora folders (/EDIFiles for order uploads, /orderAcknowledgements for downloads); use /EDIFiles_test only during testing
SFTP_DECORA_ROOT=/EDIFiles
SFTP_DECORA_ACK_ROOT=/orderAcknowledgements
```

### Queue Worker & SFTP Verification

Check that a queue worker is active so queued `SendOrderXmlToDecora` jobs upload order XMLs:

```bash
ps aux | grep "queue:work"
```

If no worker is running, configure either **Supervisor**:

```ini
[program:blindsmarket-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /path/to/production/artisan queue:work database --sleep=3 --tries=5 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=1
redirect_stderr=true
stdout_logfile=/path/to/production/storage/logs/worker.log
```

or a **1-minute Cron job** (for cPanel/WHM without Supervisor):
for stage:
```bash
(crontab -u blindsmarketco -l 2>/dev/null; echo "* * * * * cd /home/blindsmarketco/public_html/stage && /bin/flock -n /tmp/blindsmarket-stage-queue.lock /usr/local/bin/php artisan queue:work database --stop-when-empty --tries=5 >> /home/blindsmarketco/public_html/stage/storage/logs/worker.log 2>&1") | crontab -u blindsmarketco -
chown -R blindsmarketco:blindsmarketco /home/blindsmarketco/public_html/stage/storage /home/blindsmarketco/public_html/stage/bootstrap/cache
rm -f /tmp/blindsmarket-stage-queue.lock
crontab -u blindsmarketco -l
```

```bash
* * * * * flock -n /tmp/blindsmarket-queue.lock php /path/to/production/artisan queue:work database --stop-when-empty --tries=5 >> /path/to/production/storage/logs/worker.log 2>&1
```

for production:
```bash
(crontab -u blindsmarketco -l 2>/dev/null; echo "* * * * * cd /home/blindsmarketco/production && /bin/flock -n /tmp/blindsmarket-prod-queue.lock /usr/local/bin/php artisan queue:work database --stop-when-empty --tries=5 >> /home/blindsmarketco/production/storage/logs/worker.log 2>&1") | crontab -u blindsmarketco -
chown -R blindsmarketco:blindsmarketco /home/blindsmarketco/production/storage /home/blindsmarketco/production/bootstrap/cache
rm -f /tmp/blindsmarket-prod-queue.lock
crontab -u blindsmarketco -l
```

for production schedule:run cron:
```bash
(crontab -u blindsmarketco -l 2>/dev/null; echo "* * * * * cd /home/blindsmarketco/production && /usr/local/bin/php artisan schedule:run >> /home/blindsmarketco/production/storage/logs/scheduler.log 2>&1") | crontab -u blindsmarketco -
```

```bash
* * * * * flock -n /tmp/blindsmarket-queue.lock php /path/to/production/artisan queue:work database --stop-when-empty --tries=5 >> /path/to/production/storage/logs/worker.log 2>&1
```
To verify it runs automatically after 1 minute:
```bash
tail -n 30 /home/blindsmarketco/production/storage/logs/worker.log
tail -n 30 /home/blindsmarketco/production/storage/logs/scheduler.log
```


to flush all currently queued jobs right now:
```bash
php artisan queue:work database --stop-when-empty --tries=5
```

Smoke-test Decora SFTP connectivity, fetch acknowledgements, and inspect failed jobs anytime with:

```bash
php artisan tinker --execute="dump(Storage::disk('sftp_decora')->files('/'));"
php artisan tinker --execute="dump(Storage::disk('sftp_decora_acknowledgements')->files('/'));"
php artisan decora:fetch-acknowledgements
php artisan queue:failed
```

To sync order acknowledgements automatically every 10 minutes via Laravel's scheduler (`routes/console.php`), ensure `* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1` is configured in cron.

See [docs/sftp-fulfillment-migration.md](docs/sftp-fulfillment-migration.md) for full architecture and troubleshooting details.

