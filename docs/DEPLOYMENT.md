# PORTIVA — Cloud / VPS Deployment Guide

## 1. Server Requirements
- Ubuntu 22.04 / 24.04 LTS (or equivalent Linux VPS)
- Nginx 1.24+
- PHP 8.2+ or 8.3+ with extensions: `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `zip`
- MySQL 8.0+ or MariaDB 10.6+
- Composer 2.x & Node.js 20+ / 24+

## 2. Production Application Setup

```bash
cd /var/www/portiva
composer install --no-dev --optimize-autoloader
npm ci && npm run build

cp .env.example .env
php artisan key:generate
```

Configure `.env` for production:
```env
APP_NAME=PORTIVA
APP_ENV=production
APP_DEBUG=false
APP_URL=https://portiva.yourdomain.com

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=portiva_prod
DB_USERNAME=portiva_user
DB_PASSWORD=STRONG_DB_PASSWORD
```

Run migrations and optimize caches:
```bash
php artisan migrate --force
php artisan db:seed --force   # Optional for demo environments
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Set directory permissions:
```bash
chown -R www-data:www-data /var/www/portiva/storage /var/www/portiva/bootstrap/cache
chmod -R 775 /var/www/portiva/storage /var/www/portiva/bootstrap/cache
```

## 3. Nginx Virtual Host Configuration

```nginx
server {
    listen 80;
    server_name portiva.yourdomain.com;
    root /var/www/portiva/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    index index.php;
    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Enable HTTPS with Let's Encrypt:
```bash
sudo certbot --nginx -d portiva.yourdomain.com
```
