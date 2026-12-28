#!/bin/sh
set -eu

if ! command -v php >/dev/null 2>&1; then
  if command -v apt-get >/dev/null 2>&1; then
    apt-get update
    apt-get install -y php-cli php-bcmath php-mbstring php-sqlite3 php-intl php-openssl sqlite3
  else
    echo "PHP runtime is unavailable and apt-get is not accessible."
    exit 127
  fi
fi

cd "ERP Client"
mkdir -p storage/database storage/logs storage/sessions storage/cache storage/uploads storage/backups

if [ ! -f .env ]; then
  APP_KEY_VALUE="${APP_KEY:-base64:$(php -r 'echo base64_encode(random_bytes(32));')}"
  cat > .env <<EOF
APP_NAME="LedgerCore ERP"
APP_ENV=${APP_ENV:-local}
APP_DEBUG=${APP_DEBUG:-false}
APP_URL=${APP_URL:-${RENDER_EXTERNAL_URL:-http://localhost:${PORT:-10000}}}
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
fi

if [ ! -f storage/database/erp.sqlite ]; then
  php artisan migrate:fresh
fi

PORT_VALUE="${PORT:-10000}"
exec php -S "0.0.0.0:${PORT_VALUE}" -t public public/index.php
