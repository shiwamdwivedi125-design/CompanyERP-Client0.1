<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;

final class AuthMiddleware
{
    public function handle(Request $request): void
    {
        if (!Auth::check()) {
            if ($request->expectsJson()) {
                Response::json(['success' => false, 'message' => 'Authentication required.'], 401);
            }
            Response::redirect('/login', 'warning', 'Please sign in to access LedgerCore ERP.');
        }

        // Redirect customer-only accounts to the dedicated Customer Portal
        if (Auth::isCustomer() && !str_starts_with($request->path, '/portal')
            && !str_starts_with($request->path, '/logout')
            && !str_starts_with($request->path, '/profile')
            && !str_starts_with($request->path, '/invoices/')
            && !str_starts_with($request->path, '/api/')) {
            Response::redirect('/portal');
        }
    }
}
