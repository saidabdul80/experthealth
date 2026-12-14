# Installing on a server

These steps install ExpertHealth on a fresh **Ubuntu 24.04 LTS** server with Nginx, PHP-FPM and MySQL, served over HTTPS. Run them as a user with `sudo`. Replace `health.example.org` with your domain and `CHANGE_ME` with a strong password.

> ExpertHealth is an academic prototype. Use synthetic data only.

## 1. System packages

PHP 8.4 or newer is required. Ubuntu 24.04 ships PHP 8.3, so add the PHP repository first.

```bash
sudo apt update && sudo apt upgrade -y
sudo apt install -y software-properties-common ca-certificates curl unzip git nginx mysql-server
sudo add-apt-repository -y ppa:ondrej/php
sudo apt update
sudo apt install -y php8.4-fpm php8.4-cli php8.4-mysql php8.4-mbstring php8.4-xml \
    php8.4-curl php8.4-zip php8.4-bcmath php8.4-intl php8.4-opcache
```

Composer:

```bash
curl -sS https://getcomposer.org/installer -o /tmp/composer-setup.php
sudo php /tmp/composer-setup.php --install-dir=/usr/local/bin --filename=composer
```

Node.js 22 is needed to build the interface. It does not run in production.

```bash
curl -fsSL https://deb.nodesource.com/setup_22.x | sudo -E bash -
sudo apt install -y nodejs
```

Check the versions:

```bash
php -v        # 8.4 or newer
composer -V
node -v       # 22.x
```

## 2. Database

```bash
sudo mysql_secure_installation
sudo mysql <<'SQL'
CREATE DATABASE experthealth CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'experthealth'@'localhost' IDENTIFIED BY 'CHANGE_ME';
GRANT ALL PRIVILEGES ON experthealth.* TO 'experthealth'@'localhost';
FLUSH PRIVILEGES;
SQL
```

## 3. Code

The Laravel application is in the `app` folder of the repository.

```bash
sudo mkdir -p /var/www && sudo chown "$USER":www-data /var/www
git clone https://github.com/saidabdul80/experthealth.git /var/www/experthealth
cd /var/www/experthealth/app
composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
```

## 4. Settings

Edit `/var/www/experthealth/app/.env`. Keep the other lines as they are.

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://health.example.org

LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=experthealth
DB_USERNAME=experthealth
DB_PASSWORD=CHANGE_ME

SESSION_SECURE_COOKIE=true
SANCTUM_STATEFUL_DOMAINS=health.example.org

# Password reset emails. Use your mail provider's SMTP details.
MAIL_MAILER=smtp
MAIL_HOST=smtp.example.org
MAIL_PORT=587
MAIL_USERNAME=CHANGE_ME
MAIL_PASSWORD=CHANGE_ME
MAIL_FROM_ADDRESS="no-reply@health.example.org"

# The Intelligent Health Expert and the guide assistant. Leave the key empty to run on rules only.
OPENAI_API_KEY=
OPENAI_MODEL=gpt-6.2-astra
```

- `APP_URL` must be the exact public address. Password reset links are built from it.
- Without working mail settings, **Forgot password?** sends nothing. Administrators can still reset a password on the Users page.
- Never commit `.env` or share the key. See [AI settings](../README.md#ai-settings) for the other `OPENAI_` values.

```bash
chmod 640 .env
```

## 5. Build the interface

The build runs `php artisan` to generate route helpers, so do it after the settings are in place.

```bash
npm ci
npm run build
rm -rf node_modules   # optional: not needed at run time
```

## 6. Database tables and the first administrator

```bash
php artisan migrate --force
php artisan db:seed --force
```

In production the seeder adds only the clinical catalogue. Demo accounts, rules, documents and patients are never seeded there. Create the first super administrator:

```bash
php artisan tinker --execute '
$password = Illuminate\Support\Str::password(16, symbols: false);
App\Models\User::create([
    "name" => "System Administrator",
    "email" => "admin@health.example.org",
    "password" => $password,
    "role" => "administrator",
    "facility_id" => null,
    "can_sign_off" => false,
    "active" => true,
    "password_change_required" => true,
]);
echo "Temporary password: {$password}", PHP_EOL;'
```

Sign in with it and choose a new password when asked. Then add facilities, roles and users from the Administration pages.

## 7. Permissions and caches

```bash
sudo chown -R "$USER":www-data storage bootstrap/cache
sudo chmod -R ug+rwX storage bootstrap/cache
php artisan optimize
```

## 8. PHP-FPM

The assistant waits for its answer inside the web request, so allow more time than `OPENAI_TIMEOUT` (30 seconds by default).

```bash
sudo sed -i 's/^max_execution_time = .*/max_execution_time = 120/' /etc/php/8.4/fpm/php.ini
sudo sed -i 's/^;\?request_terminate_timeout = .*/request_terminate_timeout = 120/' /etc/php/8.4/fpm/pool.d/www.conf
sudo systemctl restart php8.4-fpm
```

## 9. Nginx

```bash
sudo tee /etc/nginx/sites-available/experthealth > /dev/null <<'NGINX'
server {
    listen 80;
    server_name health.example.org;
    root /var/www/experthealth/app/public;
    index index.php;

    client_max_body_size 2m;
    charset utf-8;

    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    location ~ ^/index\.php(/|$) {
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
        fastcgi_read_timeout 120s;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
NGINX
sudo ln -s /etc/nginx/sites-available/experthealth /etc/nginx/sites-enabled/
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t && sudo systemctl reload nginx
```

Replies are shown while they are written. The application sends `X-Accel-Buffering: no`, so Nginx passes them on at once. Do not add a proxy or CDN in front that buffers responses.

## 10. HTTPS and firewall

```bash
sudo apt install -y certbot python3-certbot-nginx
sudo certbot --nginx -d health.example.org --redirect
sudo ufw allow OpenSSH
sudo ufw allow 'Nginx Full'
sudo ufw enable
```

Certbot renews the certificate automatically.

## 11. Check it

```bash
curl -I https://health.example.org/up     # 200 OK
curl -I https://health.example.org/login  # 200 OK
```

Open the site, sign in as the administrator and open the user guide at `/docs`.

No queue worker or scheduler is needed: the application does not queue jobs or run scheduled tasks.

## Updating

```bash
cd /var/www/experthealth/app
php artisan down
git pull
composer install --no-dev --optimize-autoloader
npm ci && npm run build && rm -rf node_modules
php artisan migrate --force
php artisan optimize:clear && php artisan optimize
sudo systemctl reload php8.4-fpm
php artisan up
```

After any change to `.env`, run `php artisan optimize:clear` and then `php artisan optimize`, because cached settings ignore `.env`.

## Backups

Back up the database and `.env` regularly, and keep backups encrypted and off the server.

```bash
mysqldump --single-transaction -u experthealth -p experthealth | gzip > experthealth-$(date +%F).sql.gz
```

## Logs

```bash
tail -f /var/www/experthealth/app/storage/logs/laravel.log
sudo tail -f /var/log/nginx/error.log
```

Logs do not contain clinical text sent to the assistant, but they can contain account emails and addresses. Restrict who can read them.
