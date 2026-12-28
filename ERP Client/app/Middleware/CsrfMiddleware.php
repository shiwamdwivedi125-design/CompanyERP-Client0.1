<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

final class CsrfMiddleware
{
    public function handle(Request $request): void
    {
        if (in_array($request->method, ['GET', 'HEAD', 'OPTIONS'], true)) {
            return;
        }
        if (str_starts_with($request->path, '/api/')) {
            return;
        }
        $token = $request->input('_token') ?? $request->header('X-CSRF-TOKEN');
        if (!Session::verifyCsrf(is_string($token) ? $token : null)) {
            Response::abort(419, 'Your session token has expired. Please refresh and try again.');
        }
    }
}
