#!/bin/sh
set -eu

cd /var/www/html
mkdir -p storage/database storage/logs storage/sessions storage/cache storage/uploads storage/backups
chown -R www-data:www-data storage

APP_KEY_VALUE="${APP_KEY:-base64:$(openssl rand -base64 32)}"
APP_URL_VALUE="${APP_URL:-${RENDER_EXTERNAL_URL:-http://localhost:10000}}"

cat > .env <<EOF
APP_NAME="LedgerCore ERP"
APP_ENV=${APP_ENV:-local}
APP_DEBUG=${APP_DEBUG:-false}
APP_URL=${APP_URL_VALUE}
APP_TIMEZONE=${APP_TIMEZONE:-Asia/Kolkata}
APP_KEY=${APP_KEY_VALUE}
DB_CONNECTION=${DB_CONNECTION:-sqlite}
DB_DATABASE=${DB_DATABASE:-storage/database/erp.sqlite}
MAIL_MAILER=${MAIL_MAILER:-log}
SESSION_LIFETIME=${SESSION_LIFETIME:-120}
UPLOAD_MAX_MB=${UPLOAD_MAX_MB:-10}
DEMO_MODE=${DEMO_MODE:-true}
EOF

chmod 600 .env

if [ ! -f storage/database/erp.sqlite ]; then
  php artisan migrate:fresh
fi

exec apache2-foreground
