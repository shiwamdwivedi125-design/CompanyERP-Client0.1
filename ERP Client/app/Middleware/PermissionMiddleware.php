<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;

final class PermissionMiddleware
{
    public function handle(Request $request, string $permission = ''): void
    {
        if ($permission !== '' && !Auth::can($permission)) {
            Response::abort(403, "Permission denied. Required capability: {$permission}");
        }
    }
}
