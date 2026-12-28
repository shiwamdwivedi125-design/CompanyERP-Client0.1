# RESTful API v1 Documentation

Base URL: `/api/v1`  
Content-Type: `application/json`  
Authentication: Active ERP authenticated session cookie (or API session). Unauthenticated requests return `401 Unauthorized`; missing role permissions return `403 Forbidden`.

## Endpoints

### 1. Health Check
- `GET /api/v1/health`
- Response (`200 OK`):
  ```json
  {
    "status": "ok",
    "application": "LedgerCore ERP",
    "db_driver": "sqlite",
    "php_version": "8.3.38"
  }
  ```

### 2. Financial Dashboard Summary
- `GET /api/v1/dashboard` *(Permission: `dashboard.view`)*
- Returns live `profit_loss` and `balance_sheet` JSON objects computed from posted journal entries.

### 3. Customers
- `GET /api/v1/customers` *(Permission: `customers.view`)*
- Returns company-isolated customer records.

### 4. Invoices
- `GET /api/v1/invoices` *(Permission: `invoices.view`)*
- `POST /api/v1/invoices` *(Permission: `invoices.create`)*
  ```json
  {
    "customer_id": 1,
    "invoice_date": "2026-12-28",
    "due_date": "2027-01-27",
    "is_interstate": false,
    "post_now": true,
    "items": [
      {
        "description": "Consulting Service",
        "quantity": 1,
        "unit_price": 10000,
        "tax_rate": 18
      }
    ]
  }
  ```

### 5. Customer Payments
- `POST /api/v1/payments` *(Permission: `payments.manage`)*
  ```json
  {
    "invoice_id": 3,
    "amount": 4000,
    "payment_date": "2026-12-28",
    "payment_method": "bank_transfer",
    "reference_number": "UTR998811"
  }
  ```

### 6. Financial Reports
- `GET /api/v1/reports/trial-balance?as_of=2026-12-28` *(Permission: `reports.view`)*
- `GET /api/v1/reports/profit-loss?from=2026-01-01&to=2026-12-31` *(Permission: `reports.view`)*
- `GET /api/v1/reports/balance-sheet?as_of=2026-12-28` *(Permission: `reports.view`)*
