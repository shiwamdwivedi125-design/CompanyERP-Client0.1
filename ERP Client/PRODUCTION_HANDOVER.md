# LedgerCore ERP Production Handover Checklist

## 1. Deployment Status
- The application source, local demo database, tests, and Oracle schema scripts are complete.
- The project is not publicly deployable to a permanent production domain until real infrastructure credentials are supplied.
- Do not set `DEMO_MODE=true` or `APP_DEBUG=true` in production.

## 2. Required Client Inputs
- Production domain and HTTPS certificate
- Oracle host, port, service name, schema, username, and password
- SMTP host, port, username, password, encryption, and sender address
- Approved payment gateway and live/test API keys
- Production company details and administrator identity
- Backup location and restore owner

## 3. Server Requirements
- PHP 8.3+
- Required extensions: `bcmath`, `openssl`, `mbstring`, `fileinfo`, `pdo_oci` or OCI8
- Oracle 19c/21c/23ai or explicitly approved MySQL 8+
- Nginx or Apache with document root set to `public/`
- HTTPS/TLS enabled
- Cron/Task Scheduler for `php artisan reminders:send`

## 4. Release Procedure
1. Copy `.env.production.example` to `.env`.
2. Generate a real key: `openssl rand -base64 32`, then store it as `APP_KEY=base64:<value>`.
3. Set the production domain and Oracle/approved database credentials.
4. Configure SMTP and payment gateway credentials, or keep the payment gateway disabled.
5. Run `php artisan deploy:check`.
6. Run the Oracle installer on the production database.
7. Seed only approved initial configuration. Remove or deactivate every demo account.
8. Create a real Super Admin with a unique password and enable TOTP 2FA.
9. Run `php artisan test`.
10. Configure HTTPS, backups, monitoring, and reminder scheduling.
11. Run a final smoke test through the production domain.

## 5. Security Release Gates
- `APP_ENV=production`
- `APP_DEBUG=false`
- `DEMO_MODE=false`
- `APP_URL=https://...`
- A unique `APP_KEY`
- Oracle or approved production database credentials
- SMTP configuration or an explicitly approved mail strategy
- Web server document root restricted to `public/`
- Demo credentials removed
- Secure backup and restore procedure tested

## 6. External Integrations
- Oracle is prepared but not activated without real credentials and OCI runtime support.
- SMTP is prepared but not activated without real credentials.
- Razorpay and Stripe adapters are prepared but remain disabled until verified credentials and callbacks are configured.

## 7. Temporary Demo Limitations
The quick Cloudflare URL is an acceptance/demo preview only. It uses the local SQLite database, seeded demo data, demo credentials, and the temporary machine process. It is not a production server or permanent deployment.
