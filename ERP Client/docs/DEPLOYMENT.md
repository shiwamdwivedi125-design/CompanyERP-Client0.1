# Production Deployment Guide

## 1. Server Requirements
- PHP 8.3+ (`bcmath`, `openssl`, `mbstring`, `fileinfo`, `gd`, `intl`, `json`, `oci8` / `pdo_oci`)
- Nginx or Apache 2.4+ with document root pointed strictly to `/public`
- Oracle Database 19c / 21c / 23ai (or configured production DB)
- HTTPS/TLS certificate (Let's Encrypt or enterprise CA)

## 2. Production `.env` Hardening
```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://erp.yourdomain.com
APP_KEY=base64:<GENERATE_NEW_32_BYTE_RANDOM_KEY>
DEMO_MODE=false
DB_CONNECTION=oracle
MAIL_MAILER=smtp
MAIL_HOST=smtp.yourdomain.com
MAIL_PORT=587
MAIL_ENCRYPTION=tls
```
1. Rotate `APP_KEY` before launching (re-encrypt bank account records if migrating).
2. Remove or deactivate all demo accounts in **User Management** and create real Super Admin credentials.
3. Force password changes for initial staff accounts and enable **2FA (TOTP)** in `/profile`.

## 3. Nginx Virtual Host Example
```nginx
server {
    listen 443 ssl http2;
    server_name erp.yourdomain.com;
    root /var/www/ledgercore-erp/public;
    index index.php;

    client_max_body_size 12M;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(env|git|sql|log|sqlite) {
        deny all;
    }
}
```

## 4. Automated Payment Reminders (Scheduler / Cron)
Schedule the reminder runner daily (or hourly):
- **Linux Cron**:
  ```cron
  0 8 * * * cd /var/www/ledgercore-erp && /usr/bin/php artisan reminders:send >> storage/logs/reminders.log 2>&1
  ```
- **Windows Task Scheduler**:
  Program: `php.exe`, Arguments: `artisan reminders:send`, Start in: `C:\path\to\ERP Client`.

## 5. Payment Gateway Integration
To accept live online payments:
- Set `PAYMENT_GATEWAY=razorpay` (or `stripe`) and configure real API keys & secrets in `.env`.
- LedgerCore verifies cryptographic signatures (`PaymentGatewayService::verifyRazorpaySignature`) before marking any online payment `completed`.
