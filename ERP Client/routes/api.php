<?php

declare(strict_types=1);

use App\Controllers\ApiController;

$router->group('/api/v1', [], static function ($r) {
    $r->get('/health', [ApiController::class, 'health']);
    $r->get('/dashboard', [ApiController::class, 'dashboard']);
    $r->get('/customers', [ApiController::class, 'customers']);
    $r->get('/invoices', [ApiController::class, 'invoices']);
    $r->post('/invoices', [ApiController::class, 'storeInvoice']);
    $r->post('/payments', [ApiController::class, 'storePayment']);
    $r->get('/reports/trial-balance', [ApiController::class, 'trialBalance']);
    $r->get('/reports/profit-loss', [ApiController::class, 'profitLoss']);
    $r->get('/reports/balance-sheet', [ApiController::class, 'balanceSheet']);
});
